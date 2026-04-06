import { toast, TypeOptions } from 'react-toastify';

export const showToast = (message: string, type: TypeOptions = 'success') => {
    toast(
        <div className="flex items-center gap-2">
            {type === 'success' && (
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" height="20" width="20" className="text-gray-700">
                    <path fillRule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clipRule="evenodd"></path>
                </svg>
            )}
            <span className="text-gray-800">{message}</span>
        </div>,
        {
            position: "bottom-right",
            autoClose: 3000,
            hideProgressBar: true,
            closeOnClick: true,
            pauseOnHover: true,
            draggable: true,
            className: 'bg-white border border-gray-200 rounded-lg shadow-lg p-4'
        }
    );
};

export const ToastContainer = () => {
    return null; 
};