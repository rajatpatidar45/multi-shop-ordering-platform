function deleteActionHandler(selector, options = {}) {
    $(document).on('click', selector, function(event) {
        event.preventDefault();

        let button = $(this);
        let form = button.closest('form');

        let confirmTitle = options.confirmTitle || button.data('confirm-title') || 'Are you sure?';
        let confirmTextSource = options.confirmText || button.data('confirm-text') || 'Do you want to proceed?';
        let confirmText = typeof confirmTextSource === 'function'
            ? confirmTextSource(button, form)
            : confirmTextSource;
        let useHtml = typeof confirmText === 'string' && (confirmText.includes('<br>') || confirmText.includes('\n'));
        let swalBody = useHtml
            ? confirmText.replace(/\n/g, '<br>')
            : confirmText;
        let adminuserText = options.adminuserText || button.data('confirm-admin-text') || 'Only Super Admin can perform this action.';
        let confirmButtonText = options.confirmButtonText || 'Yes, proceed!';
        
        if(window.current_user_type != window.is_super_admin) {
            Swal.fire({
                icon: 'error',
                title: 'Permission Denied',
                text: adminuserText,
            });
            return;
        }

        Swal.fire({
            title: confirmTitle,
            ...(useHtml ? { html: swalBody } : { text: swalBody }),
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: confirmButtonText
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    });
}

function inactiveCheckboxHandler(selector, options = {}) {
    $(document).on('click', selector, function(event) {
        let checkbox = $(this);
        let form = checkbox.closest('form');

        let warningTitle = options.warningTitle || checkbox.data('warning-title') || 'Are you sure?';
        let warningText = options.warningText || checkbox.data('warning-text') || 'This action may unlink associated items.';
        let adminErrorTitle = options.adminErrorTitle || 'Permission Denied';
        let adminErrorText = options.adminErrorText || 'Only Super Admin can inactivate this item.';
        let confirmButtonText = options.confirmButtonText || 'Yes, inactivate it!';

        if(window.current_user_type == window.is_super_admin) {
            if (!checkbox.is(':checked')) {
                event.preventDefault();
                checkbox.prop('checked', true);

                Swal.fire({
                    title: warningTitle,
                    text: warningText,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: confirmButtonText
                }).then((result) => {
                    if (result.isConfirmed) {
                        checkbox.prop('checked', false);
                        form.submit();
                    }
                });
            } else {
                form.submit();
            }
        } else {
            if (!checkbox.is(':checked')) {
                event.preventDefault();
                checkbox.prop('checked', true);
                Swal.fire({
                    icon: 'error',
                    title: adminErrorTitle,
                    text: adminErrorText
                });
            } else {
                form.submit();
            }
        }
    });
}
