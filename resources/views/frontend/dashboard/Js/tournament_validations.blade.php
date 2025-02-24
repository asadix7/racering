    <script>

        function setInputFilter(textbox, inputFilter){
            ["input", "keydown", "keyup", "mousedown", "mouseup", "select", "contextmenu", "drop"].forEach(function(event){
                textbox.addEventListener(event, function() {
                    if (inputFilter(this.value)) {
                        this.oldValue = this.value;
                        this.oldSelectionStart = this.selectionStart;
                        this.oldSelectionEnd = this.selectionEnd;
                    } else if (this.hasOwnProperty("oldValue")) {
                        this.value = this.oldValue;
                        this.setSelectionRange(this.oldSelectionStart, this.oldSelectionEnd);
                    } else {
                        this.value = "";
                    }
                });
            });
        }



        $(document).ready(function () {


            const maxCapacity = $("#form-capacity-input").data('max');
            const maxEntry = $("#form-game__entry-input").data('max');
            const maxChances = $("input[name=hasRetryChances]").data('max');

            setInputFilter(document.getElementById("form-capacity-input"), function(value) {
                if(maxCapacity < value){
                    Toast.fire({
                        title: `حداکثر ظرفیت مسابقه ${maxCapacity} میباشد`,
                        icon: `info`,
                    });
                    return false;
                }
                return /^\d*\.?\d*$/.test(value); // Allow digits and '.' only, using a RegExp
            });


            setInputFilter(document.getElementById("form-game__entry-input"), function(value) {
                if(maxEntry < value){
                    Toast.fire({
                        title: `حداکثر هزینه ورودی مسابقه ${maxEntry} میباشد`,
                        icon: `info`,
                    });
                    return false;
                }
                return /^\d*\.?\d*$/.test(value); // Allow digits and '.' only, using a RegExp
            });




        });


    </script>

