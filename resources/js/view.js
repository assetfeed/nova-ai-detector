/** How the marks show: highlight passages, side bars only, off. The choice is remembered per browser. */
export const MARKS_VIEWS = ['highlight', 'bars', 'off']

const VIEW_KEY = 'assetfeed.ai-detector.marks-view'

export function readView() {
    try {
        const saved = localStorage.getItem(VIEW_KEY)

        return MARKS_VIEWS.includes(saved) ? saved : 'highlight'
    } catch (e) {
        return 'highlight'
    }
}

export function writeView(view) {
    try {
        localStorage.setItem(VIEW_KEY, view)
    } catch (e) {
        // Storage blocked: the choice lasts for this visit.
    }
}
