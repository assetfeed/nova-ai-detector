<!--
  The hover card of a marked passage (mark-layer.js openCard): icon, verdict, words, a bar and the share, as on the AI detector
  page of the site. A picture of what the marks already say, so hidden from assistive tech; no pointer events, fixed to the
  viewport, above the hovered line unless there is no room. Icons: Lucide Bot, User and CircleQuestionMark (24px grid).
-->
<template>
    <Teleport to="body">
        <div v-if="card" class="nai-mcard" :class="[`nai-mcard--${card.kind}`, { 'is-above': card.above }]"
             :style="{ left: `${card.left}px`, top: `${card.top}px` }" aria-hidden="true">
            <div class="nai-mcard__head">
                <span class="nai-mcard__icon">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <template v-if="card.kind === 'ai'"><path d="M12 8V4H8"/><rect width="16" height="12" x="4" y="8" rx="2"/><path d="M2 14h2"/><path d="M20 14h2"/><path d="M15 13v2"/><path d="M9 13v2"/></template>
                        <template v-else-if="card.kind === 'human'"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></template>
                        <template v-else><circle cx="12" cy="12" r="10"/><path d="M9 9.5a3 2.5 0 016 0c0 2-2 2-3 3.5"/><path d="M12 17h.01"/></template>
                    </svg>
                </span>
                <span class="nai-mcard__label">{{ card.label }}</span>
                <span class="nai-mcard__words">{{ card.words }}</span>
            </div>
            <div v-if="card.fill !== null" class="nai-mcard__meter"><i :style="{ width: `${Math.max(card.fill, 2)}%` }"></i></div>
            <p v-if="card.share" class="nai-mcard__share"><span class="nai-mcard__dot"></span>{{ card.share }}</p>
        </div>
    </Teleport>
</template>

<script>
export default {
    props: { card: { type: Object, default: null } },
}
</script>
