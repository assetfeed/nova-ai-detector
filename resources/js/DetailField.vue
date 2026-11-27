<template>
    <panel-item :index="index" :field="field">
        <template #value>
            <!-- The text in a white area inset in the grey frame, the AI bar under it (the look of the AI detector page of the site). -->
            <div class="nai-frame">
                <div ref="body" class="nai-body">
                    <div ref="text" class="nai-text" v-html="html"></div>
                    <div ref="layer" class="aid-marks" aria-hidden="true"></div>
                </div>
                <div class="nai-bar">
                    <button type="button" class="nai-mbadge" :class="`nai-mbadge--${level}`"
                            :disabled="!canJump" :title="state.status === 'ok' && !state.stale ? __('An orange bar or tint marks text that reads as AI-written: rewrite it. Yellow: the detectors disagree, reread. Hover a passage for a hint; click to jump to the next orange passage.') : ''"
                            @click="next">
                        <span class="nai-mbadge__dot" :class="{ 'is-spinning': checking }"></span>
                        <span class="nai-mbadge__label">{{ badgeText }}</span>
                        <span v-if="state.status === 'ok' && !state.stale" class="nai-mbadge__meter"><i :style="{ width: meterWidth }"></i></span>
                        <template v-if="canJump"><span class="nai-mbadge__divider"></span><span class="nai-mbadge__next">{{ __(':count to rewrite ↓', { count: flagged.length }) }}</span></template>
                    </button>
                    <MarksView v-if="state.status === 'ok' && !state.stale" :model-value="marksView" @update:model-value="setView" />
                    <span class="nai-mspacer"></span>
                    <span v-if="error" class="nai-error">{{ error }}</span>
                    <span v-else-if="checkedAt" class="nai-mwhen">{{ __('Checked :when', { when: checkedAt }) }}</span>
                    <button type="button" class="nai-mrecheck" :disabled="checking" @click="recheck">
                        {{ checking ? __('Checking…') : __('Recheck') }}
                    </button>
                </div>
                <MarkCard :card="card" />
            </div>
        </template>
    </panel-item>
</template>

<script>
import { markRaw } from 'vue'
import MarkCard from './MarkCard.vue'
import MarksView from './MarksView.vue'
import { collectBlocks, marksFor } from './core/marks'
import { layerCss, MarkPainter } from './core/layer'
import { plainTextToHtml, sanitizeHtml } from './sanitize'
import { readView, writeView } from './view'
import './marks.css'

const STYLE_ID = 'nai-layer-style'

function isDark() {
    return document.documentElement.classList.contains('dark')
}

// The layer's rules go into the page once; they change with the theme.
function paintLayerStyle() {
    let style = document.getElementById(STYLE_ID)

    if (!style) {
        style = document.createElement('style')
        style.id = STYLE_ID
        document.head.appendChild(style)
    }

    style.textContent = layerCss(isDark())
}

export default {
    components: { MarkCard, MarksView },

    props: ['index', 'resource', 'resourceName', 'resourceId', 'field'],

    data() {
        return {
            state: this.field.aiState && this.field.aiState.status ? this.field.aiState : { status: 'none', windows: [] },
            flagged: markRaw([]),
            marksView: readView(),
            checking: false,
            error: null,
            painter: null,
            themeWatch: null,
            cursor: -1,
            card: null,
        }
    },

    computed: {
        html() {
            const value = this.field.value ?? ''

            return this.field.plainText ? plainTextToHtml(value) : sanitizeHtml(String(value))
        },
        recheckUrl() {
            const parts = [this.resourceName, this.resourceId, this.field.attribute].map((part) => encodeURIComponent(part))

            return `/nova-vendor/assetfeed-ai-detector/${parts.join('/')}/check`
        },
        hidden() {
            return this.marksView === 'off'
        },
        pct() {
            return Math.round((this.state.ai_fraction || 0) * 100)
        },
        level() {
            if (this.state.stale) {
                return 'idle'
            }
            if (this.state.status === 'ok') {
                return this.pct > 50 ? 'high' : this.pct >= 20 ? 'mid' : 'low'
            }
            return this.state.status === 'error' ? 'error' : 'idle'
        },
        meterWidth() {
            return `${Math.max(this.pct, 2)}%`
        },
        badgeText() {
            if (this.state.status === 'none') {
                return this.__('AI check: not run yet')
            }
            if (this.state.stale) {
                return this.__('Text changed since the check: recheck')
            }
            if (this.state.status === 'ok') {
                return this.__('AI text :percent%', { percent: this.pct })
            }
            return this.state.status === 'unsupported_language' ? this.__('AI check: English only') : this.__('AI check: too little text')
        },
        canJump() {
            return this.state.status === 'ok' && !this.state.stale && !this.hidden && this.flagged.length > 0
        },
        checkedAt() {
            return this.state.checked_at ? new Date(this.state.checked_at).toLocaleString() : null
        },
    },

    watch: {
        html() {
            this.$nextTick(() => this.draw())
        },
    },

    mounted() {
        paintLayerStyle()
        this.painter = markRaw(new MarkPainter({
            root: this.$refs.text,
            layer: this.$refs.layer,
            place: () => {
                const frame = this.$refs.body.getBoundingClientRect()
                const text = this.$refs.text.getBoundingClientRect()
                const pad = parseFloat(getComputedStyle(this.$refs.text).paddingLeft) || 0

                return { dx: -frame.left, dy: -frame.top, barX: text.left - frame.left + pad - 14 }
            },
            onCard: (card) => {
                this.card = card
            },
            t: (text, ...args) => args.reduce((out, arg, i) => out.replace(`{${i}}`, arg), this.__(text)),
        }))
        this.draw()

        // Nova switches the theme with a class on <html>: the marks follow it.
        this.themeWatch = new MutationObserver(() => {
            paintLayerStyle()
            this.painter?.schedule()
        })
        this.themeWatch.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] })
    },

    beforeUnmount() {
        this.themeWatch?.disconnect()
        this.painter?.destroy()
        this.painter = null
    },

    methods: {
        draw() {
            if (!this.painter) {
                return
            }

            const blocks = collectBlocks(this.$refs.text)
            // The windows number the server's lines: marks are drawn only if this page's lines are the same ones.
            const same = Array.isArray(this.state.lines) && this.state.lines.length === blocks.length && this.state.lines.every((line, i) => line === blocks[i].text)
            const marks = this.state.stale || !same ? [] : marksFor(blocks, this.state)

            this.flagged = markRaw(marks.filter((mark) => mark.kind === 'ai').map((mark) => mark.el))
            this.cursor = -1
            this.painter.update({ marks, windows: this.state.windows || [], view: this.marksView })
        },

        setView(view) {
            this.marksView = view
            this.card = null
            writeView(view)
            this.draw()
        },

        next() {
            if (!this.canJump) {
                return
            }
            this.cursor = (this.cursor + 1) % this.flagged.length
            this.flagged[this.cursor].scrollIntoView({ block: 'center', behavior: 'smooth' })
        },

        async recheck() {
            this.checking = true
            this.error = null

            try {
                // The server builds the lines from the record itself; nothing but the request goes up.
                const { data } = await Nova.request().post(this.recheckUrl)

                this.state = data
                this.$nextTick(() => this.draw())
            } catch (e) {
                const message = e?.response?.status === 422 ? e.response.data?.message : null

                this.error = message ? this.__(message) : this.__('AI check failed')
            } finally {
                this.checking = false
            }
        },
    },
}
</script>

<style>
.nai-frame { display: flex; flex-direction: column; width: 100%; border-radius: 26px; background: var(--nai-frame); }
.nai-body { position: relative; margin: 6px 6px 0; overflow: hidden; border-radius: 20px; background: var(--nai-paper); }
.nai-text { position: relative; z-index: 1; word-break: normal; overflow-wrap: break-word; padding: 18px 24px 18px 40px; color: var(--nai-ink); font-size: 15px; line-height: 1.6; }
.nai-text p, .nai-text li, .nai-text dd, .nai-text dt { margin: 0 0 .6em; }
.nai-text h1, .nai-text h2, .nai-text h3, .nai-text h4, .nai-text h5, .nai-text h6 { margin: 1em 0 .4em; font-weight: 600; line-height: 1.3; }
.nai-text h1 { font-size: 1.5em; } .nai-text h2 { font-size: 1.3em; } .nai-text h3 { font-size: 1.15em; }
.nai-text ul, .nai-text ol { margin: 0 0 .6em; padding-left: 1.4em; }
.nai-text ul { list-style: disc; } .nai-text ol { list-style: decimal; }
.nai-text blockquote { margin: 0 0 .6em; padding-left: 1em; border-left: 3px solid var(--nai-line); }
.nai-text pre { margin: 0 0 .6em; white-space: pre-wrap; }
.nai-text a { text-decoration: underline; }
.nai-text table { border-collapse: collapse; } .nai-text td, .nai-text th { padding: 2px 8px; border: 1px solid var(--nai-line); text-align: left; }
.nai-text > :last-child { margin-bottom: 0; }
.nai-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 4px; padding: 6px 12px 12px; }
.nai-error { margin: 0; padding: 4px 0; font-size: 12px; color: rgb(190, 18, 60); }
html.dark .nai-error { color: rgb(253, 164, 175); }
</style>
