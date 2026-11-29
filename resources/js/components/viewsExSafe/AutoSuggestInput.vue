<template>
    <div class="relative">
        <input
            :value="modelValue"
            @input="handleInput"
            @focus="showSuggestions = true"
            @blur="handleBlur"
            @keydown="handleKeydown"
            :placeholder="placeholder"
            :required="required"
            :maxlength="maxlength"
            :class="inputClass"
            :type="type"
        />

        <!-- Suggestions -->
        <div
            v-if="showSuggestions && filteredSuggestions.length > 0"
            class="absolute z-50 mt-1 max-h-60 w-full overflow-y-auto rounded-md border border-gray-300 bg-white shadow-lg"
        >
            <div
                v-for="(suggestion, index) in filteredSuggestions"
                :key="index"
                @mousedown="selectSuggestion(suggestion)"
                :class="[
                    'cursor-pointer border-b border-gray-100 px-3 py-2 last:border-b-0 hover:bg-blue-50',
                    selectedIndex === index ? 'bg-blue-100' : '',
                ]"
            >
                <div class="flex items-center justify-between">
                    <span class="text-gray-800">{{ suggestion.libelle || 'Libellé non défini' }}</span>
                    <span class="rounded bg-gray-100 px-2 py-1 text-xs text-gray-500">
                        {{ suggestion.type || 'Existant' }}
                    </span>
                </div>
                <div v-if="suggestion.description" class="mt-1 text-xs text-gray-600">
                    {{ suggestion.description }}
                </div>
            </div>
        </div>

        <!-- Message d'alerte si doublon exact -->
        <div v-if="exactMatch" class="mt-1 rounded border border-red-200 bg-red-50 p-2 text-sm text-red-600">
            ⚠️ Attention : Un élément avec ce libellé existe déjà
        </div>

        <!-- Message de confirmation si libellé unique -->
        <div
            v-if="modelValue && !exactMatch && filteredSuggestions.length === 0"
            class="mt-1 rounded border border-green-200 bg-green-50 p-2 text-sm text-green-600"
        >
            ✅ Ce libellé est disponible
        </div>
    </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';

const props = defineProps({
    modelValue: {
        type: String,
        default: '',
    },
    suggestions: {
        type: Array,
        default: () => [],
    },
    placeholder: {
        type: String,
        default: 'Saisir un libellé...',
    },
    required: {
        type: Boolean,
        default: false,
    },
    maxlength: {
        type: Number,
        default: 100,
    },
    inputClass: {
        type: String,
        default: 'w-full border p-2 rounded focus:ring-2 focus:ring-blue-500 focus:border-blue-500',
    },
    type: {
        type: String,
        default: 'text',
    },
    minLength: {
        type: Number,
        default: 2,
    },
});

const emit = defineEmits(['update:modelValue', 'suggestion-selected']);

const showSuggestions = ref(false);
const selectedIndex = ref(-1);

// Filtrer les suggestions basées sur la saisie
const filteredSuggestions = computed(() => {
    if (!props.modelValue || props.modelValue.length < props.minLength) {
        return [];
    }

    const searchTerm = props.modelValue.trim().toLowerCase();
    const filtered = props.suggestions
        .filter(
            (suggestion) =>
                suggestion.libelle &&
                suggestion.libelle.trim().toLowerCase().includes(searchTerm) &&
                suggestion.libelle.trim().toLowerCase() !== searchTerm,
        )
        .slice(0, 8); // Limiter à 8 suggestions

    // Debug: afficher les suggestions filtrées

    return filtered;
});

// Vérifier s'il y a un doublon exact
const exactMatch = computed(() => {
    if (!props.modelValue) return false;
    const searchTerm = props.modelValue.trim().toLowerCase();
    return props.suggestions.some((suggestion) => suggestion.libelle && suggestion.libelle.trim().toLowerCase() === searchTerm);
});

// Gérer la saisie
const handleInput = (event) => {
    const value = event.target.value;
    // Émettre la valeur trimmée pour éviter les espaces en début/fin
    emit('update:modelValue', value.trim());
    selectedIndex.value = -1;

    if (value.trim().length >= props.minLength) {
        showSuggestions.value = true;
    } else {
        showSuggestions.value = false;
    }
};

// Gérer la sélection d'une suggestion
const selectSuggestion = (suggestion) => {
    emit('update:modelValue', suggestion.libelle ? suggestion.libelle.trim() : '');
    emit('suggestion-selected', suggestion);
    showSuggestions.value = false;
    selectedIndex.value = -1;
};

// Gérer les touches du clavier
const handleKeydown = (event) => {
    if (!showSuggestions.value || filteredSuggestions.value.length === 0) return;

    switch (event.key) {
        case 'ArrowDown':
            event.preventDefault();
            selectedIndex.value = Math.min(selectedIndex.value + 1, filteredSuggestions.value.length - 1);
            break;
        case 'ArrowUp':
            event.preventDefault();
            selectedIndex.value = Math.max(selectedIndex.value - 1, -1);
            break;
        case 'Enter':
            event.preventDefault();
            if (selectedIndex.value >= 0) {
                selectSuggestion(filteredSuggestions.value[selectedIndex.value]);
            }
            break;
        case 'Escape':
            showSuggestions.value = false;
            selectedIndex.value = -1;
            break;
    }
};

// Gérer la perte de focus
const handleBlur = () => {
    // Délai pour permettre la sélection par clic
    setTimeout(() => {
        showSuggestions.value = false;
        selectedIndex.value = -1;
    }, 200);
};

// Surveiller les changements de suggestions
watch(
    () => props.suggestions,
    () => {
        if (props.modelValue && props.modelValue.length >= props.minLength) {
            showSuggestions.value = true;
        }
    },
    { deep: true },
);
</script>
