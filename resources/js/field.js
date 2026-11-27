import DetailField from './DetailField.vue'

// Detail page only: the field is read-only and never part of a form or the index.
Nova.booting((app) => {
    app.component('detail-ai-detection', DetailField)
})
