<?php if (! empty($registrationProfile)): ?>
<script>
(() => {
    const data = <?= json_encode($registrationProfile, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const normalizeValues = (raw) => {
        if (Array.isArray(raw)) return raw.map(String);
        if (typeof raw === 'string' && raw.startsWith('[') && raw.endsWith(']')) {
            try {
                const parsed = JSON.parse(raw);
                if (Array.isArray(parsed)) return parsed.map(String);
            } catch (e) {}
        }
        return [String(raw ?? '')];
    };
    Object.entries(data).forEach(([name, value]) => {
        const fields = document.querySelectorAll('[name="' + name + '"], [name="' + name + '[]"]');
        const values = normalizeValues(value);
        fields.forEach((field) => {
            if (field.type === 'checkbox' || field.type === 'radio') {
                field.checked = values.includes(field.value);
            } else if (field.tagName === 'SELECT' && field.multiple) {
                Array.from(field.options).forEach((option) => { option.selected = values.includes(option.value); });
            } else if (field.tagName !== 'SELECT') {
                if (!field.value) field.value = values[0];
            } else {
                const match = Array.from(field.options).find((opt) => values.includes(opt.value));
                if (match && !field.value) field.value = match.value;
            }
        });
    });
})();
</script>
<?php endif; ?>
