<script>

    function calculateTotalAwards() {
        let totalAwardsAmount = 0;
        $('.awards').find('input[type="number"]').each(function() {
            totalAwardsAmount += parseFloat($(this).val()) || 0;
        });
        return totalAwardsAmount;
    }

    function checkTotalAwards(input) {
        let maxTotalAwards = $('.addAward').data('maxtotal');
        let totalAwardsAmount = calculateTotalAwards();
        if (totalAwardsAmount > maxTotalAwards) {
            Swal.fire({
                icon: 'info',
                text: `مجموع جوایز نمی‌تواند بیشتر از ${maxTotalAwards} تومان باشد`
            });
            // بازگرداندن مقدار قبلی
            input.val(input.data('previousValue'));
            return false;
        }
        return true;
    }

    function addAward() {
        let awards = $('.awards');
        let awardsCounter = awards.children().length;
        let maxAwards = $('.addAward').data('max');
        let maxTotalAwards = $('.addAward').data('maxtotal');


        if (awardsCounter + 1 <= maxAwards) {

            if (calculateTotalAwards() + 1000 <= maxTotalAwards) {
                // فرض کنید جایزه جدید حداقل 1000 تومان است
                awards.append(`<label>جایزه نفر ${num2str(awardsCounter + 1)}
                <input class="input-text awards-input" name="awards[${awardsCounter}]" type="number" step="1000" value="1000">
            </label>`);
                let newInput = awards.find('input[name="awards[' + awardsCounter + ']"]');
                // اضافه کردن رویداد change به فیلد ورودی جدید
                newInput.on('change', function() {
                    checkTotalAwards(newInput);
                });
                // نگهداری مقدار اولیه
                newInput.data('previousValue', newInput.val());
            } else {
                Swal.fire({
                    icon: 'info',
                    text: `مجموع جوایز نمی‌تواند بیشتر از ${maxTotalAwards} تومان باشد`
                });
            }
        } else {
            Swal.fire({
                icon: 'info',
                text: `امکان افزودن بیشتر از ${maxAwards} آیتم وجود ندارد`
            });
        }
    }

    $('.awards').find('input[type="number"]').on('change', function() {
        checkTotalAwards();
    });


</script>

