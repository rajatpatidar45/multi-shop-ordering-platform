
let lastRange = {};
let activeEditorId = null;
const JUMBOINTROHEAD_BOLD = "{{ Constants::JUMBO_INTRO_BOLD }}";
const JUMBOINTROHEAD_REGULAR = "{{ Constants::JUMBO_INTRO_REGULAR }}";

function htmlToPlainText(html) {
    const div = document.createElement('div');
    div.innerHTML = html;
    return div.textContent;
}

function renderPlaceholderDropdown(editorId) {
    const dropdown = document.createElement('select');
    dropdown.id = editorId + '_placeholder_dropdown';
    dropdown.className = 'form-control mb-2';
    dropdown.innerHTML = '<option value="">Select Placeholder...</option>' +
    placeholders.map(ph => '<option value="' + ph.key + '">' + ph.label + '</option>').join('');

    // Insert placeholder on change
    dropdown.addEventListener('change', function () {
        const value = this.value;
        if (value) {
            const $editor = $('#' + editorId);
            $editor.summernote('focus');

            // Restore selection before insert
            if (lastRange[editorId]) {
                $editor.summernote('invoke', 'editor.restoreRange', lastRange[editorId]);
            }

            $editor.summernote('invoke', 'editor.insertText', value);
            $editor.summernote('invoke', 'editor.saveRange'); // Save again for next insert
            this.value = ''; // Reset dropdown
        }
    });

    // Save cursor range before dropdown steals focus
    dropdown.addEventListener('mousedown', function () {
        const $editor = $('#' + editorId);
        if ($editor.is(':focus')) {
            lastRange[editorId] = $editor.summernote('invoke', 'editor.createRange');
        }
    });

    // Track cursor on editor activity
    $('#' + editorId).on('summernote.focus summernote.keyup summernote.mouseup', function () {
        lastRange[editorId] = $(this).summernote('invoke', 'editor.createRange');
    });

    // Insert the dropdown above the editor
    $('#' + editorId).parent().prepend(dropdown);
}

$(document).ready(function () {
    if ($.ui && $.ui.tooltip) {
        $.widget.bridge('uitooltip', $.ui.tooltip);
    }
    // function copyPlainTextButton(context) {
    //     const ui = $.summernote.ui;

    //     // Create button
    //     const button = ui.button({
    //         contents: '<i class="fa fa-copy"></i> Copy Plain Text',
    //         click: function () {
    //             // Get plain text by stripping HTML
    //             const plainText = context.invoke('code').replace(/<[^>]*>?/gm, '').trim();

    //             // Copy to clipboard
    //             navigator.clipboard.writeText(plainText)
    //                 .then(() => {
    //                     // alert('Plain text copied to clipboard!');
    //                 })
    //                 .catch(err => {
    //                     console.error('Failed to copy: ', err);
    //                 });
    //         }
    //     });

    //     return button.render(); // return button as jQuery object
    // }

    // --- NEW: Paste Plain Text button --- 
    function pastePlainTextButton(context) { 
        const ui = $.summernote.ui; 
        const button = ui.button({ 
            contents: '<i class="fa fa-paste"></i> Paste Plain Text', 
            click: async function () { 
                try {
                    let plainText = ''; 
                    if (navigator.clipboard && navigator.clipboard.readText) {
                        plainText = await navigator.clipboard.readText(); 
                    } else { 
                        alert('Your browser does not support clipboard paste via JS. Please use Ctrl+V.'); 
                        return; 
                    }
                    // Ensure plain text (strip any stray HTML) 
                    plainText = htmlToPlainText(plainText); 

                    // Restore saved range before inserting 
                    context.invoke('editor.restoreRange'); 

                    // Insert as plain text at cursor 
                    context.invoke('editor.insertText', plainText); 

                    // Save range again after insert 
                    context.invoke('editor.saveRange'); 
                } catch (err) { 
                    console.error('Failed to paste: ', err); 
                }
            }
        });
        return button.render();
    }

    $('.select2').select2();
    const summernoteOptions = {
        height: 150,
        fontNames: ['Arial', 'Arial Black', 'Comic Sans MS', 'Courier New', 'Times New Roman', 'Roboto', 'JumboIntroHead-Bold', 'JumboIntroHead-Regular','JumboIntroHead-Heavy'],
        fontNamesIgnoreCheck: ['Arial', 'Arial Black',  'JumboIntroHead-Bold', 'JumboIntroHead-Regular','JumboIntroHead-Heavy'],
        buttons: {
            // copyPlainText: copyPlainTextButton,
            pastePlainText: pastePlainTextButton 
        },
            toolbar: [
            ...$.summernote.options.toolbar, // use Summernote's internal default toolbar
            // ['custom', ['copyPlainText', 'pastePlainText']]
            ['custom', ['pastePlainText']]
        ],
    };
    const summernoteFields = ['#event_description', '#ean_code_instructions', '#unique_code_instructions', '#spinFlowDescription', '#generalFlowDescription', '#mailDescription','#QnaDescription','#promotions_checkbox_label','#privacy_policy_checkbox_label'];
    summernoteFields.forEach(function (selector) {
        $(selector).summernote(summernoteOptions);
        renderPlaceholderDropdown(selector.replace('#', ''));
    });
});