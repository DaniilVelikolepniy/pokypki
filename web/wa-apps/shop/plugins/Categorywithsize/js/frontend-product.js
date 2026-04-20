(function () {
    function selectSku() {
        if (!window.categorywithsizeSelectedSkuId) {
            return;
        }

        var selector = '[name="sku_id"][value="' + window.categorywithsizeSelectedSkuId + '"]';
        var input = document.querySelector(selector);

        if (!input) {
            return;
        }

        if (input.type === 'radio' || input.type === 'checkbox') {
            input.checked = true;
        } else {
            input.value = window.categorywithsizeSelectedSkuId;
        }

        input.dispatchEvent(new Event('change', {
            bubbles: true
        }));
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', selectSku);
    } else {
        selectSku();
    }
})();