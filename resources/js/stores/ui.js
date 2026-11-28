import { defineStore } from 'pinia';

/** Estado de UI global: diálogo de confirmación. */
export const useUiStore = defineStore('ui', {
    state: () => ({
        confirm: { show: false, title: '', text: '', color: 'error', okText: 'Confirmar', resolve: null },
    }),
    actions: {
        /** `if (await ui.ask('¿Eliminar producto?')) ...` */
        ask(title, text = 'Esta acción no se puede deshacer.', color = 'error', okText = 'Confirmar') {
            return new Promise((resolve) => {
                this.confirm = { show: true, title, text, color, okText, resolve };
            });
        },
        answer(value) {
            this.confirm.resolve?.(value);
            this.confirm.show = false;
        },
    },
});
