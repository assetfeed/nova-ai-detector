<!--
  How the AI marks show: Highlight passages, Side bars only, Hide marks. Three round icon buttons in a faint track, the chosen one
  a white thumb (the AI detector page of the site). A radio group: arrows move the choice. Icons: Lucide Highlighter, TextQuote,
  EyeOff (24px grid).
-->
<template>
    <div ref="group" class="nai-mviews" role="radiogroup" :aria-label="__('Marks view')" @keydown="onKey">
        <button v-for="v in views" :key="v" type="button" role="radio" class="nai-mviews__btn" :data-view="v"
                :aria-checked="modelValue === v ? 'true' : 'false'" :aria-label="labels[v]" :title="labels[v]"
                :tabindex="modelValue === v ? 0 : -1" @click="$emit('update:modelValue', v)">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <template v-if="v === 'highlight'"><path d="m9 11-6 6v3h9l3-3"/><path d="m22 12-4.6 4.6a2 2 0 0 1-2.8 0l-5.2-5.2a2 2 0 0 1 0-2.8L14 4"/></template>
                <template v-else-if="v === 'bars'"><path d="M17 5H3"/><path d="M21 12H8"/><path d="M21 19H8"/><path d="M3 12v7"/></template>
                <template v-else><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/></template>
            </svg>
        </button>
    </div>
</template>

<script>
import { MARKS_VIEWS } from './view'

export default {
    props: { modelValue: { type: String, default: 'highlight' } },

    emits: ['update:modelValue'],

    data() {
        return { views: MARKS_VIEWS }
    },

    computed: {
        labels() {
            return {
                highlight: this.__('Highlight passages'),
                bars: this.__('Side bars only'),
                off: this.__('Hide marks'),
            }
        },
    },

    methods: {
        onKey(event) {
            const step = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[event.key]

            if (!step) {
                return
            }

            event.preventDefault()

            const index = MARKS_VIEWS.indexOf(this.modelValue)
            const next = MARKS_VIEWS[(index + step + MARKS_VIEWS.length) % MARKS_VIEWS.length]

            this.$emit('update:modelValue', next)
            this.$nextTick(() => this.$refs.group?.querySelector(`[data-view="${next}"]`)?.focus())
        },
    },
}
</script>
