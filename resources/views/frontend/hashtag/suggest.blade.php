<style>
    .suggestions {
        border: 1px solid #ccc;
        max-height: 100px;
        overflow-y: auto;
        display: none;
        position: absolute;
        background-color: white;
        margin-top: 40px;
    }
    .suggestion-item {
        padding: 5px;
        cursor: pointer;
    }
    .suggestion-item:hover {
        background-color: #f0f0f0;
    }
</style>
<div id="suggestions" class="suggestions"></div>
<textarea name="{{$txtName}}" id="{{$txtId}}" class="{{ $txtClass ?? '' }}" rows="1" placeholder="متن دیدگاه خود را اینجا وارد نمایید ....">{{old('content')}}</textarea>
<div class="hatshtag_section" style="display: none">
    <b>تگ شده: </b>
    <ul style="direction: ltr;display: inline-flex;list-style-type: none;"></ul>
</div>

<script>
    $(document).ready(function() {
        $('#content').on('input', function(event) {
            const text = $(this).val();
            const hashtagIndex = text.lastIndexOf('@');

            if (hashtagIndex !== -1) {
                const query = text.slice(hashtagIndex + 1);
                if (query.length > 0) {
                    fetchSuggestions(query);
                } else {
                    $('#suggestions').hide();
                }
            } else {
                $('#suggestions').hide();
            }
        });

        function fetchSuggestions(query) {
            $.ajax({
                url: '/user-suggestions',
                method: 'GET',
                data: { query: query },
                success: function(data) {
                    const suggestions = $('#suggestions');
                    suggestions.empty();
                    if (data.length > 0) {
                        data.forEach(user => {
                            suggestions.append(`<div class="suggestion-item" data-name="${user.username}" data-display="${user.displayName}">${user.displayName}</div>`);
                        });
                        suggestions.show();
                    } else {
                        suggestions.hide();
                    }
                }
            });
        }

        $(document).on('click', '.remove_user_tag', function() {
            // var item = $(this).attr('data-val');
            // $('input[name="user_tags[]"][value='+item+']').remove();
            // $(this).remove();
            $(this).parent().remove();
        });

        $(document).on('click', '.suggestion-item', function() {

            const name = $(this).data('name');
            const display = $(this).data('display');
            $('.hatshtag_section').show();

            var hashTagContent = '';
            if($('.remove_user_tag').length > 0){
                hashTagContent = ', ';
            }
            hashTagContent = hashTagContent +'<li style="padding: 0px 5px 0px 5px;"><span style="color:orangered;font-weight: 300;">'+ display+'</span><a href="javascript:void(0)" class="remove_user_tag" data-val="'+name+'"><i class="icon-trash"></i></a><input name="user_tags[]" type="hidden" value="'+name+'"></li>';

            let content = $('#content').val();
            const hashtagIndex = content.lastIndexOf('#');
            content = content.substring(0, hashtagIndex);
            $('#content').val(content);

            $('#suggestions').hide();
            $('.hatshtag_section ul').append(hashTagContent);

        });
    });
</script>