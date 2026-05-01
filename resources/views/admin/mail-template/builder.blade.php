<!doctype html>
<html class="no-js" lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Mail Template Builder</title>
    <meta name="description" content="">
    <meta property="og:title" content="">
    <meta property="og:type" content="">
    <meta property="og:url" content="">
    <meta property="og:image" content="">
    <meta property="og:image:alt" content="">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/icon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/icon.png">
    <link rel="stylesheet" href="{{ asset('assets/admin/css/grapes.min.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        html,
        body {
            margin: 0;
            height: 100%;
            overflow: hidden;
            background: #f1f3f5;
            font-family: Arial, sans-serif;
        }

        #gjs {
            height: 100vh;
        }

        #loader {
            display: none;
        }

        #loader.loading {
            display: block;
            position: fixed;
            z-index: 99999;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 23, 42, 0.55);
        }

        #loader.loading::after {
            content: "";
            position: absolute;
            top: 50%;
            left: 50%;
            width: 42px;
            height: 42px;
            margin-top: -21px;
            margin-left: -21px;
            border-radius: 50%;
            border: 3px solid #fff;
            border-top-color: transparent;
            animation: spin 0.7s linear infinite;
        }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .builder-toast {
            position: fixed;
            top: 14px;
            left: 14px;
            z-index: 100000;
            border-radius: 6px;
            padding: 8px 12px;
            font-size: 13px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.25);
            background: #111827;
            color: #fff;
        }

        .builder-toast--error {
            background: #b91c1c;
        }

        .builder-toast--success {
            background: #065f46;
        }

    </style>
</head>
<body>
<div id="loader"></div>

@if(session('success'))
    <div class="builder-toast builder-toast--success">{{ session('success') }}</div>
@endif

<div id="gjs"></div>

<script src="https://cdn.jsdelivr.net/npm/grapesjs@0.22.2"></script>
<script src="https://unpkg.com/grapesjs-mjml"></script>
<script src="https://unpkg.com/grapesjs-custom-code"></script>
<script src="https://unpkg.com/grapesjs-plugin-export"></script>
<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const routes = {
        back: @json(route('admin.mail-template.index', $shopRouteValue)),
        gpData: @json(route('admin.mail-template.gp-data', [$shopRouteValue, $template])),
        save: @json(route('admin.mail-template.update-builder', [$shopRouteValue, $template])),
        upload: @json(route('admin.mail-template.upload', [$shopRouteValue, $template])),
        images: @json(route('admin.mail-template.images', [$shopRouteValue, $template])),
    };

    const defaultMjml = @json($template->content ?: '<mjml><mj-body><mj-section><mj-column><mj-text>Begin hier</mj-text></mj-column></mj-section></mj-body></mjml>');
    const fontCSS = `
        <style>
            @font-face {
                font-family: "JumboIntroHead-Regular";
                src: url("{{ asset('assets/fonts/JumboIntroHead-Regular.otf') }}") format("opentype");
                font-weight: 400;
                font-style: normal;
            }

            @font-face {
                font-family: "JumboIntroHead-Bold";
                src: url("{{ asset('assets/fonts/JumboIntroHead-Bold.otf') }}") format("opentype");
                font-weight: 700;
                font-style: normal;
            }

            @font-face {
                font-family: "JumboIntroHead-Heavy";
                src: url("{{ asset('assets/fonts/JumboIntroHead-Heavy.otf') }}") format("opentype");
                font-weight: 900;
                font-style: normal;
            }

            @font-face {
                font-family: "JumboMindset-Regular";
                src: url("{{ asset('assets/fonts/JumboMindset-Regular.otf') }}") format("opentype");
                font-weight: 400;
                font-style: normal;
            }

            @font-face {
                font-family: "JumboMindset-Slim";
                src: url("{{ asset('assets/fonts/JumboMindset-Slim.otf') }}") format("opentype");
                font-weight: 300;
                font-style: normal;
            }
        </style>
    `;
    const styleTagForHtml = fontCSS;

    function showLoading() {
        document.getElementById("loader").classList.add("loading");
    }

    function hideLoading() {
        document.getElementById("loader").classList.remove("loading");
    }

    function showToast(message, type = "success") {
        const toast = document.createElement("div");
        toast.className = "builder-toast " + (type === "error" ? "builder-toast--error" : "builder-toast--success");
        toast.textContent = message;
        document.body.appendChild(toast);

        setTimeout(() => {
            toast.remove();
        }, 2800);
    }

    function parseProjectData(rawValue) {
        if (rawValue && typeof rawValue === "object" && !Array.isArray(rawValue)) {
            return rawValue;
        }

        if (typeof rawValue === "string" && rawValue.trim() !== "") {
            try {
                const parsed = JSON.parse(rawValue);
                if (parsed && typeof parsed === "object" && !Array.isArray(parsed)) {
                    return parsed;
                }
            } catch (error) {
                return {};
            }
        }

        return {};
    }

    function ensureDefaultPage(projectData) {
        if (!projectData.pages || !Array.isArray(projectData.pages) || projectData.pages.length === 0) {
            projectData.pages = [{
                name: "Page 1",
                component: defaultMjml,
            }];
        }

        return projectData;
    }

    async function fetchProjectData() {
        try {
            const response = await fetch(routes.gpData, {
                headers: { "Accept": "application/json" },
            });
            if (!response.ok) {
                throw new Error("Failed to load project data");
            }
            const data = await response.json();
            return ensureDefaultPage(parseProjectData(data));
        } catch (error) {
            const fallbackData = parseProjectData(@json($projectData ?: '{}'));
            return ensureDefaultPage(fallbackData);
        }
    }

    async function storeProject(payload, successCallback, errorCallback) {
        const headers = new Headers();
        headers.append("Accept", "application/json");

        const body = new FormData();
        body.append("content", payload.pageData);
        body.append("gp_data", JSON.stringify(payload.projectData || {}));
        body.append("html_content", payload.htmlContent);
        body.append("_token", csrfToken);

        try {
            const response = await fetch(routes.save, {
                method: "POST",
                headers,
                body,
                credentials: "same-origin",
            });
            const result = await response.json();
            if (!response.ok || result.status === false) {
                throw new Error(result.message || "Unable to save template.");
            }
            if (typeof payload.onStored === "function") {
                payload.onStored(result);
            }
            successCallback(result);
        } catch (error) {
            errorCallback(error);
        }
    }

    async function uploadImage(files, successCallback, errorCallback) {
        const headers = new Headers();
        headers.append("Accept", "application/json");

        const body = new FormData();
        body.append("_token", csrfToken);
        for (let index = 0; index < files.length; index += 1) {
            body.append("images[]", files[index]);
        }

        try {
            const response = await fetch(routes.upload, {
                method: "POST",
                headers,
                body,
                credentials: "same-origin",
            });
            const result = await response.json();
            if (!response.ok || result.status === false) {
                throw new Error(result.message || "Upload failed.");
            }
            successCallback(result);
        } catch (error) {
            errorCallback(error);
        }
    }

    async function fetchImages() {
        try {
            const response = await fetch(routes.images, {
                headers: { "Accept": "application/json" },
            });
            if (!response.ok) {
                return [];
            }

            const result = await response.json();
            if (Array.isArray(result.images)) {
                return result.images;
            }
        } catch (error) {
            return [];
        }

        return [];
    }

    function grapesjsBackButtonPlugin(editor, opts = {}) {
        const {
            buttonId = "go-back",
            panelId = "options",
            buttonLabel = "Back",
            onClick = () => {
                // noop
            },
        } = opts;

        editor.Commands.add(buttonId, {
            run(ed) {
                if (typeof onClick === "function") {
                    onClick(ed);
                }
            },
        });

        const panel = editor.Panels.getPanel(panelId);
        if (panel) {
            const buttons = panel.get("buttons");
            buttons.add({
                id: buttonId,
                className: "fa fa-arrow-left",
                command: buttonId,
                attributes: { title: buttonLabel },
            }, { at: 0 });
        }
    }

    function grapesjsStoreButtonPlugin(editor, opts = {}) {
        const {
            buttonId = "store-project",
            panelId = "options",
            buttonLabel = "Save",
            onStored = () => {},
            styleTag = "",
        } = opts;

        editor.Commands.add(buttonId, {
            run(ed) {
                const projectData = ed.getProjectData();
                const page = ed.Pages.getSelected();
                const component = page ? page.getMainComponent() : null;

                let mjml = ed.getHtml({ component });
                const css = ed.getCss({ component });
                if (mjml === "") {
                    mjml = defaultMjml;
                }

                let htmlContent = "<html><body>" + mjml + "</body></html>";
                try {
                    const mjmlResult = ed.runCommand("mjml-code-to-html");
                    if (mjmlResult && mjmlResult.html) {
                        htmlContent = mjmlResult.html;
                    }
                } catch (error) {
                    htmlContent = "<html><body>" + mjml + "</body></html>";
                }

                if (styleTag && htmlContent.includes("</head>")) {
                    htmlContent = htmlContent.replace("</head>", styleTag + "</head>");
                }

                const inlineStyleTag = "<style>" + css + "</style>";
                const pageData = mjml + inlineStyleTag;

                if (typeof onStored === "function") {
                    onStored({ projectData, pageData, htmlContent });
                }
            },
        });

        editor.Panels.addButton(panelId, {
            id: buttonId,
            className: "fa fa-save",
            command: buttonId,
            attributes: { title: buttonLabel },
        });
    }

    function grapesjsResetButtonPlugin(editor, opts = {}) {
        const {
            buttonId = "reset-project",
            panelId = "options",
            buttonLabel = "Reset",
            defaultMarkup = defaultMjml,
        } = opts;

        editor.Commands.add(buttonId, {
            run(ed) {
                if (window.confirm("Do you want to reset? This will permanently delete all content.") !== true) {
                    return;
                }

                ed.runCommand("core:canvas-clear");
                ed.loadProjectData({
                    pages: [{
                        name: "Page 1",
                        component: defaultMarkup,
                    }],
                });
            },
        });

        const panel = editor.Panels.getPanel(panelId);
        if (panel) {
            const buttons = panel.get("buttons");
            buttons.add({
                id: buttonId,
                className: "fa fa-undo",
                command: buttonId,
                attributes: { title: buttonLabel },
            }, { at: 1 });
        }
    }

    var _hasPlaceholderDropdown = false;
    function grapesjsPlaceholdersPlugin(editor, opts = {}) {
        editor.on("rte:enable", ({ rte, el }) => {
            const placeholders = opts.placeholders || [
                { value: "[first_name]", label: "First Name" },
                { value: "[shop_name]", label: "Shop Name" },
                { value: "[shop_phone]", label: "Shop Phone" },
                { value: "[shop_email]", label: "Shop Email" },
                { value: "[shop_address]", label: "Shop Address" },
                { value: "[customer_name]", label: "Customer Name" },
                { value: "[user_name]", label: "User Name" },
                { value: "[customer_email]", label: "Customer Email" },
                { value: "[customer_phone]", label: "Customer Phone" },
                { value: "[order_number]", label: "Order Number" },
                { value: "[order_status]", label: "Order Status" },
                { value: "[previous_order_status]", label: "Previous Order Status" },
                { value: "[pickup_date]", label: "Pickup Date" },
                { value: "[pickup_time]", label: "Pickup Time" },
                { value: "[pickup_datetime]", label: "Pickup Date Time" },
                { value: "[pickup_info]", label: "Pickup Info" },
                { value: "[order_total]", label: "Order Total" },
                { value: "[order_created_at]", label: "Order Created At" },
                { value: "[payment_status]", label: "Payment Status" },
                { value: "[order_items_text]", label: "Order Items Text" },
                { value: "[order_items_html]", label: "Order Items HTML" },
                { value: "[order_items_detailed_text]", label: "Order Items Detailed Text" },
                { value: "[order_items_detailed_html]", label: "Order Items Detailed HTML" },
                { value: "[current_year]", label: "Current Year" },
            ];

            if (_hasPlaceholderDropdown) {
                return;
            }
            _hasPlaceholderDropdown = true;

            const options = placeholders.reduce(function(pre, next) {
                return pre + '<option value="' + next.value + '">' + next.label + "</option>";
            }, "");

            const select = '<select class="gjs-field placeholders" name="Placeholders">'
                + "<option>Placeholders</option>"
                + options
                + "</select>";

            const applyPlaceholderControlStyle = function(buttonElement, selectElement) {
                if (!buttonElement || !selectElement) {
                    return null;
                }

                if (buttonElement.firstChild !== selectElement || buttonElement.childNodes.length > 1) {
                    buttonElement.textContent = "";
                    buttonElement.appendChild(selectElement);
                }

                buttonElement.style.padding = "0";
                buttonElement.style.minWidth = "150px";
                buttonElement.style.width = "150px";
                buttonElement.style.overflow = "hidden";

                selectElement.style.width = "150px";
                selectElement.style.height = "24px";
                selectElement.style.border = "1px solid #4b5563";
                selectElement.style.borderRadius = "3px";
                selectElement.style.background = "#1f2937";
                selectElement.style.color = "#fff";
                selectElement.style.fontSize = "12px";
                selectElement.style.lineHeight = "24px";
                selectElement.style.padding = "0 22px 0 8px";
                selectElement.style.outline = "none";
                selectElement.style.display = "block";

                return selectElement;
            };

            const getPlaceholderSelect = function(action) {
                if (!action || !action.btn || typeof action.btn.querySelector !== "function") {
                    return null;
                }

                const selectElement = action.btn.querySelector("select.placeholders");
                if (!selectElement) {
                    return null;
                }

                return applyPlaceholderControlStyle(action.btn, selectElement);
            };

            const normalizeRenderedPlaceholderControl = function() {
                const renderedSelect = document.querySelector(".gjs-rte-toolbar select.placeholders");
                if (!renderedSelect) {
                    return;
                }

                const buttonElement = renderedSelect.closest("button") || renderedSelect.parentElement;
                applyPlaceholderControlStyle(buttonElement, renderedSelect);
            };

            const schedulePlaceholderNormalization = function() {
                normalizeRenderedPlaceholderControl();
                if (typeof requestAnimationFrame === "function") {
                    requestAnimationFrame(normalizeRenderedPlaceholderControl);
                }
                setTimeout(normalizeRenderedPlaceholderControl, 0);
                setTimeout(normalizeRenderedPlaceholderControl, 80);
                setTimeout(normalizeRenderedPlaceholderControl, 250);
            };

            rte.add("placeholders", {
                icon: select,
                event: "change",
                result: function(instance, action) {
                    const selectElement = getPlaceholderSelect(action);
                    if (!selectElement) {
                        return;
                    }

                    instance.insertHTML("" + selectElement.value);
                    selectElement.value = "Placeholders";
                },
                update: function(instance, action) {
                    const selectElement = getPlaceholderSelect(action);
                    if (selectElement && selectElement.value !== "Placeholders") {
                        selectElement.value = selectElement.value;
                    }
                },
            });

            schedulePlaceholderNormalization();
        });
    }

    function grapesjsCustomFontsPlugin(editor) {
        const fontOptions = [
            { name: "JumboIntroHead-Regular", value: "JumboIntroHead-Regular, Arial, Helvetica, sans-serif" },
            { name: "JumboIntroHead-Bold", value: "JumboIntroHead-Bold, Arial, Helvetica, sans-serif" },
            { name: "JumboIntroHead-Heavy", value: "JumboIntroHead-Heavy, Arial, Helvetica, sans-serif" },
            { name: "JumboMindset-Regular", value: "JumboMindset-Regular, Arial, Helvetica, sans-serif" },
            { name: "JumboMindset-Slim", value: "JumboMindset-Slim, Arial, Helvetica, sans-serif" },
            { name: "Arial", value: "Arial, Helvetica, sans-serif" },
            { name: "Georgia", value: "Georgia, serif" },
            { name: "Verdana", value: "Verdana, Geneva, sans-serif" },
        ];

        editor.on("load", () => {
            setTimeout(() => {
                const styleManager = editor.StyleManager;
                const sector = styleManager.getSector("typography");
                if (!sector) {
                    return;
                }

                const properties = sector.get("properties");
                const fontProperty = properties.find((property) => property.get("property") === "font-family");

                if (fontProperty) {
                    const existingOptions = fontProperty.attributes.options || [];
                    fontProperty.attributes.options = [...fontOptions, ...existingOptions];
                    styleManager.render();
                    return;
                }

                styleManager.addProperty("typography", {
                    name: "Font",
                    property: "font-family",
                    type: "select",
                    defaults: "Arial",
                    options: fontOptions,
                });
            }, 100);
        });
    }

    (async function initBuilder() {
        const projectData = await fetchProjectData();
        const images = await fetchImages();
        projectData.assets = images || [];

        const editor = grapesjs.init({
            container: "#gjs",
            plugins: [
                (instance) => {
                    grapesjsStoreButtonPlugin(instance, {
                        buttonId: "store-project",
                        panelId: "options",
                        buttonLabel: "Save",
                        styleTag: styleTagForHtml,
                        onStored: ({ projectData: data, pageData, htmlContent }) => {
                            showLoading();
                            storeProject({
                                projectData: data,
                                pageData,
                                htmlContent,
                                onStored: () => {},
                            }, (result) => {
                                hideLoading();
                                showToast(result.message || "Template saved successfully.");
                            }, (error) => {
                                hideLoading();
                                showToast(error.message || "Unable to save template.", "error");
                            });
                        },
                    });
                },
                (instance) => {
                    grapesjsBackButtonPlugin(instance, {
                        buttonId: "go-back",
                        panelId: "options",
                        buttonLabel: "Back",
                        onClick: () => {
                            window.location.href = routes.back;
                        },
                    });
                },
                (instance) => {
                    grapesjsResetButtonPlugin(instance, {
                        buttonId: "reset-project",
                        panelId: "options",
                        buttonLabel: "Reset",
                        defaultMarkup: defaultMjml,
                    });
                },
                (instance) => {
                    grapesjsPlaceholdersPlugin(instance);
                },
                "grapesjs-mjml",
                "grapesjs-custom-code",
                "grapesjs-plugin-export",
                (instance) => {
                    grapesjsCustomFontsPlugin(instance);
                },
            ],
            projectData: projectData || {},
            pluginsOpts: {},
            storageManager: false,
            assetManager: {
                uploadFile(event) {
                    const files = event.dataTransfer ? event.dataTransfer.files : event.target.files;
                    if (!files || !files.length) {
                        return;
                    }

                    showLoading();
                    uploadImage(files, (result) => {
                        const manager = editor.AssetManager;
                        if (Array.isArray(result.images) && result.images.length) {
                            manager.add(result.images);
                        }
                        hideLoading();
                        showToast(result.message || "Images uploaded successfully.");
                    }, (error) => {
                        hideLoading();
                        showToast(error.message || "Upload failed.", "error");
                    });
                },
            },
            canvas: {
                styles: [
                    "/assets/css/mail.css?v=1.0.5",
                ],
            },
        });
    })();
</script>
</body>
</html>
