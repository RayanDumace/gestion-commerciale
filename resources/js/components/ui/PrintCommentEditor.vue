<template>
    <Teleport to="body">
        <div v-if="open" class="fixed inset-0 z-[1400] flex items-center justify-center bg-slate-950/60 p-3 backdrop-blur-sm sm:p-6" @click.self="$emit('close')">
            <div class="flex max-h-[94vh] w-full max-w-6xl flex-col overflow-hidden rounded-2xl border border-white/20 bg-white shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="print-comment-title">
                <header class="flex shrink-0 items-center justify-between border-b border-blue-800 bg-gradient-to-r from-blue-700 to-indigo-700 px-5 py-4 text-white sm:px-6">
                    <div>
                        <h2 id="print-comment-title" class="flex items-center gap-2 text-lg font-semibold sm:text-xl"><span aria-hidden="true">📝</span> Commentaire d'impression</h2>
                        <p class="mt-1 text-sm text-blue-100">Ajoutez un commentaire formaté au PDF {{ documentLabel }}.</p>
                    </div>
                    <button type="button" class="grid h-10 w-10 place-items-center rounded-lg text-2xl text-white/80 transition hover:bg-white/10 hover:text-white focus:outline-none focus:ring-2 focus:ring-white/70" aria-label="Fermer l'éditeur" @click="$emit('close')">×</button>
                </header>

                <main class="min-h-0 flex-1 overflow-y-auto bg-slate-50 p-4 sm:p-6">
                    <div class="grid min-h-[430px] grid-cols-1 gap-4 lg:grid-cols-[88px_minmax(0,1fr)_minmax(0,1fr)]">
                        <aside class="rounded-xl border border-slate-200 bg-white p-2 shadow-sm" aria-label="Outils de mise en forme">
                            <p class="mb-2 px-1 text-center text-[10px] font-bold uppercase tracking-wider text-slate-400">Outils</p>
                            <div class="grid grid-cols-5 gap-1.5 lg:grid-cols-1">
                                <label class="col-span-2 flex cursor-pointer flex-col items-center gap-1 rounded-lg border border-slate-200 px-1 py-2 text-[10px] font-medium text-slate-600 transition hover:border-blue-300 hover:bg-blue-50 lg:col-span-1">
                                    <span class="text-xs font-bold text-slate-800">Taille</span>
                                    <select v-model="fontSize" class="w-full rounded border-0 bg-slate-100 px-1 py-1 text-center text-xs font-semibold text-slate-700 focus:ring-2 focus:ring-blue-500" aria-label="Taille du texte sélectionné" @mousedown="rememberSelection" @change="applyFontSize">
                                        <option v-for="size in fontSizes" :key="size" :value="size">{{ size }}</option>
                                    </select>
                                </label>
                                <label class="col-span-2 flex cursor-pointer flex-col items-center justify-center gap-1 rounded-lg border border-slate-200 px-1 py-2 text-[10px] font-medium text-slate-600 transition hover:border-blue-300 hover:bg-blue-50 lg:col-span-1">
                                    <span class="text-xs font-bold text-slate-800">Couleur</span>
                                    <span class="flex items-center gap-1.5">
                                        <input v-model="textColor" type="color" class="h-6 w-9 cursor-pointer rounded border-0 bg-transparent p-0" aria-label="Couleur du texte sélectionné" @mousedown="rememberSelection" @change="applyColor" />
                                        <span class="h-3 w-3 rounded-full ring-1 ring-slate-300" :style="{ backgroundColor: textColor }"></span>
                                    </span>
                                </label>
                                <button v-for="tool in tools" :key="tool.type" type="button" class="flex min-h-14 flex-col items-center justify-center gap-1 rounded-lg border border-transparent text-slate-600 transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500" :title="tool.label" :aria-label="tool.label" @mousedown.prevent="applyFormat(tool.type)">
                                    <span class="text-lg leading-none" :class="tool.className">{{ tool.icon }}</span>
                                    <span class="text-[10px] font-medium">{{ tool.label }}</span>
                                </button>
                            </div>
                        </aside>

                        <section class="flex min-h-[360px] flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                            <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
                                <div><h3 class="text-sm font-semibold text-slate-900">Votre texte</h3><p class="text-xs text-slate-500">Sélectionnez le texte, puis appliquez un outil.</p></div>
                                <span class="rounded-full bg-slate-100 px-2 py-1 text-[10px] font-semibold uppercase tracking-wide text-slate-500">HTML</span>
                            </div>
                            <label for="printCommentTextarea" class="sr-only">Commentaire d'impression</label>
                            <textarea id="printCommentTextarea" ref="textarea" :value="modelValue" class="min-h-[300px] flex-1 resize-none border-0 bg-white p-4 font-mono text-sm leading-6 text-slate-800 focus:ring-2 focus:ring-inset focus:ring-blue-500" placeholder="Saisissez le commentaire qui apparaîtra sur le PDF..." @beforeinput="handleBeforeInput" @input="updateValue" @select="rememberSelection" @keyup="rememberSelection" @click="rememberSelection" @keydown.enter.prevent="insertLineBreak" @keydown.tab.prevent="insertTab" @paste="handlePaste"></textarea>
                        </section>

                        <section class="flex min-h-[360px] flex-col overflow-hidden rounded-xl border border-blue-200 bg-white shadow-sm">
                            <div class="flex items-center justify-between border-b border-blue-100 bg-blue-50/70 px-4 py-3">
                                <div><h3 class="flex items-center gap-2 text-sm font-semibold text-blue-950"><span aria-hidden="true">📄</span> Aperçu du rendu</h3><p class="text-xs text-blue-700/70">Résultat affiché sur le PDF.</p></div>
                                <span class="h-2.5 w-2.5 rounded-full bg-emerald-500" title="Aperçu à jour"></span>
                            </div>
                            <div class="flex-1 bg-slate-100 p-4 sm:p-5">
                                <div class="print-comment-preview mx-auto min-h-full max-w-[520px] rounded-sm bg-white p-6 text-sm leading-6 text-slate-800 shadow-md ring-1 ring-slate-200" v-html="preview"></div>
                            </div>
                        </section>
                    </div>
                    <p class="mt-3 flex items-start gap-2 text-xs text-slate-500"><span aria-hidden="true">💡</span> Le commentaire sera enregistré et placé au-dessus des informations du client.</p>
                </main>

                <footer class="flex shrink-0 flex-col-reverse gap-2 border-t border-slate-200 bg-white px-4 py-4 sm:flex-row sm:justify-end sm:px-6">
                    <button type="button" class="rounded-lg px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-slate-400" :disabled="busy" @click="$emit('close')">Annuler</button>
                    <button type="button" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-2.5 text-sm font-semibold text-amber-800 transition hover:bg-amber-100 focus:outline-none focus:ring-2 focus:ring-amber-500 disabled:cursor-not-allowed disabled:opacity-60" :disabled="busy" @click="$emit('print-without-comment')">Imprimer sans commentaire</button>
                    <button type="button" class="rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 sm:min-w-56" :disabled="busy" @click="$emit('save-and-print')">{{ busy ? 'Préparation du PDF…' : '💾 Enregistrer et imprimer' }}</button>
                </footer>
            </div>
        </div>
    </Teleport>
</template>

<script setup lang="ts">
import { computed, nextTick, reactive, ref } from 'vue';

const props = withDefaults(defineProps<{ open: boolean; modelValue: string; documentLabel?: string; busy?: boolean }>(), {
    documentLabel: 'du document',
    busy: false,
});

const emit = defineEmits<{
    'update:modelValue': [value: string];
    close: [];
    'print-without-comment': [];
    'save-and-print': [];
}>();

const textarea = ref<HTMLTextAreaElement | null>(null);
const fontSize = ref('14');
const textColor = ref('#1e293b');
const selection = reactive({ start: 0, end: 0 });
const fontSizes = ['10', '12', '14', '16', '18', '20', '24'];
const tools = [
    { type: 'bold', icon: 'G', label: 'Gras', className: 'font-bold' },
    { type: 'italic', icon: 'I', label: 'Italique', className: 'font-serif italic' },
    { type: 'underline', icon: 'S', label: 'Souligné', className: 'underline' },
    { type: 'list', icon: '≡', label: 'Liste', className: 'font-bold' },
    { type: 'tab', icon: '→|', label: 'Tabulation', className: 'font-mono font-bold' },
] as const;
const preview = computed(() => props.modelValue || '<span class="text-slate-400">Votre commentaire formaté apparaîtra ici.</span>');

function updateValue(event: Event) {
    emit('update:modelValue', (event.target as HTMLTextAreaElement).value);
    rememberSelection();
}

function rememberSelection() {
    if (!textarea.value) return;
    selection.start = textarea.value.selectionStart;
    selection.end = textarea.value.selectionEnd;
}

async function replaceSelection(content: string) {
    if (selection.start === selection.end) return;
    emit('update:modelValue', `${props.modelValue.slice(0, selection.start)}${content}${props.modelValue.slice(selection.end)}`);
    const start = selection.start;
    await nextTick();
    textarea.value?.focus();
    textarea.value?.setSelectionRange(start, start + content.length);
    rememberSelection();
}

async function insertAtCursor(content: string) {
    if (!textarea.value) return;
    rememberSelection();
    const start = selection.start;
    const end = selection.end;
    emit('update:modelValue', `${props.modelValue.slice(0, start)}${content}${props.modelValue.slice(end)}`);
    await nextTick();
    const caret = start + content.length;
    textarea.value?.focus();
    textarea.value?.setSelectionRange(caret, caret);
    rememberSelection();
}

function applyFormat(type: typeof tools[number]['type']) {
    if (type === 'tab') {
        void insertAtCursor('&emsp;&emsp;');
        return;
    }
    const selected = props.modelValue.slice(selection.start, selection.end);
    if (!selected) return;
    if (type === 'bold') void replaceSelection(`<strong>${selected}</strong>`);
    if (type === 'italic') void replaceSelection(`<em>${selected}</em>`);
    if (type === 'underline') void replaceSelection(`<u>${selected}</u>`);
    if (type === 'list') {
        const items = selected.split(/(?:\r?\n|<br\s*\/?\s*>)/i).map((item) => item.replace(/^[-•]\s*/, '').trim()).filter(Boolean).map((item) => `<li>${item}</li>`).join('');
        void replaceSelection(`<ul>${items}</ul>`);
    }
}

function applyFontSize() {
    const selected = props.modelValue.slice(selection.start, selection.end);
    if (selected) void replaceSelection(`<span style="font-size: ${fontSize.value}px">${selected}</span>`);
}

function applyColor() {
    const selected = props.modelValue.slice(selection.start, selection.end);
    if (selected) {
        void replaceSelection(`<span style="color: ${textColor.value}">${selected}</span>`);
        return;
    }
    textarea.value?.focus();
}

function escapeHtml(value: string) {
    return value.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

async function insertActiveColoredText(value: string) {
    if (!textarea.value) return;
    rememberSelection();

    const start = selection.start;
    const end = selection.end;
    const escapedValue = escapeHtml(value);
    const openingTag = `<span style="color: ${textColor.value}">`;
    const closingTag = '</span>';
    const before = props.modelValue.slice(0, start);
    const after = props.modelValue.slice(end);
    const lastOpeningTag = before.lastIndexOf(openingTag);
    const lastClosingTag = before.lastIndexOf(closingTag);
    const isInsideActiveColor = start === end && lastOpeningTag > lastClosingTag && after.startsWith(closingTag);

    let nextValue: string;
    let caret: number;

    if (isInsideActiveColor) {
        nextValue = `${before}${escapedValue}${after}`;
        caret = start + escapedValue.length;
    } else {
        nextValue = `${before}${openingTag}${escapedValue}${closingTag}${after}`;
        caret = start + openingTag.length + escapedValue.length;
    }

    emit('update:modelValue', nextValue);
    await nextTick();
    textarea.value?.focus();
    textarea.value?.setSelectionRange(caret, caret);
    rememberSelection();
}

function handleBeforeInput(event: InputEvent) {
    if (event.inputType !== 'insertText' || !event.data || event.isComposing) return;
    event.preventDefault();
    void insertActiveColoredText(event.data);
}

function insertLineBreak() {
    void insertAtCursor('<br>\n');
}

function insertTab() {
    void insertAtCursor('&emsp;&emsp;');
}

function handlePaste(event: ClipboardEvent) {
    const text = event.clipboardData?.getData('text/plain');
    if (!text || !/[\r\n]/.test(text)) return;
    event.preventDefault();
    void insertAtCursor(text.replace(/\r?\n/g, '<br>\n'));
}
</script>

<style scoped>
.print-comment-preview :deep(ul) { list-style: disc; margin: 0.5rem 0; padding-left: 1.5rem; }
.print-comment-preview :deep(ol) { list-style: decimal; margin: 0.5rem 0; padding-left: 1.5rem; }
</style>
