import { reactive } from 'vue';

export function useMessageModal() {
    const state = reactive({
        open: false,
        title: '',
        message: '',
        type: 'info', // info | success | error | warning | confirm
        confirmText: 'Confirmer',
        cancelText: 'Annuler',
        showCancel: false,
    });

    let resolver = null;

    function close(result = false) {
        state.open = false;
        if (resolver) {
            resolver(result);
            resolver = null;
        }
    }

    function confirm() {
        close(true);
    }

    function showMessage(message, options = {}) {
        state.title = options.title || (options.type === 'success' ? 'Succès' : options.type === 'error' ? 'Erreur' : options.type === 'warning' ? 'Attention' : 'Information');
        state.message = message;
        state.type = options.type || 'info';
        state.confirmText = options.confirmText || 'OK';
        state.cancelText = options.cancelText || 'Annuler';
        state.showCancel = false;
        state.open = true;
        return new Promise((resolve) => {
            resolver = resolve;
        });
    }

    function showConfirm(message, options = {}) {
        state.title = options.title || 'Confirmation';
        state.message = message;
        state.type = options.type || 'confirm';
        state.confirmText = options.confirmText || 'Confirmer';
        state.cancelText = options.cancelText || 'Annuler';
        state.showCancel = true;
        state.open = true;
        return new Promise((resolve) => {
            resolver = resolve;
        });
    }

    return { messageModal: state, showMessage, showConfirm, closeMessageModal: close, confirmMessageModal: confirm };
}
