<style>
    .alert-primary {
        color: #004085;
        background-color: #cce5ff;
        border-color: #b8daff;
    }
    .alert {
        position: relative;
        padding: 0.75rem 1.25rem;
        margin-bottom: 1rem;
        border: 1px solid transparent;
        border-radius: 0.25rem;
    }

</style>


<div class="custom-checkbox">

    <div class="alert alert-primary" role="alert">
        در صورت نیاز به تغییر حالت آنلاین و حضوری پس از ثبت بازی ، نیاز است از طریق تیکت اطلاع دهید
    </div>
<div class="d-flex">
    <div class="d-flex">
    <input name="is_presence" value="0"
           checked id="c33" {{old('is_presence') == 0 ? 'checked':''}}
           type="radio">
    <label for="c33">مسابقه آنلاین است</label>
    </div>
    <div class="d-flex mr-5">
    <input name="is_presence" value="1" id="c3" {{old('is_presence') == 1 ?'checked':''}}
    type="radio">
    <label for="c3">مسابقه حضوری است</label>
    </div>
</div>

</div>


<div class="address_containerss">
    <div class="is_presence">
        <div class="address_field">
            <label for="input-address">آدرس
                <textarea id="input-address" maxlength="255" name="address" placeholder="آدرس محل برگزاری">{{old('address')}}</textarea>
            </label>
            <div class="search-results"></div>
        </div>
        <div class="map_field">
            <div class="city_fields">
                <label for="input-province">استان
                    <select id="input-province" class="show_province" name="province" onchange="getCities()">
                        <option value="" disabled selected>استان را انتخاب کنید</option>
                        @foreach($provinces as $province)
                            <option value="{{$province->id}}" {{old('province') == $province->id?'selected':''}}>{{$province->name}}</option>
                        @endforeach
                    </select>
                </label>
                <label for="input-city">شهر
                    <select id="input-city" class="show_city"  data-selected="{{old('city')}}" name="city">
                        <option value="" disabled selected>شهر را انتخاب کنید</option>
                    </select>
                </label>
            </div>
            <div id="map"></div>
            <input type="hidden" name="latitude" value="{{old('latitude') ??  "35.6997021054039"}}">
            <input type="hidden" name="longitude" value="{{old('longitude') ?? "51.33811120184514" }}">
            <p style="font-weight: bold;
  font-size: 14px;" class="text-secondary">برای انتخاب لوکیشن دقیق محل برگزاری میتوانید در دسکتاپ از دکمه های ترکیبی Ctrl+اسکرول موس و در موبایل و تبلت از زوم دو انگشتی استفاده کنید. و در انتها
                روی محل مورد نظر کلیک کنید.</p>
        </div>
    </div>
</div>


<script type="text/javascript" src="{{ asset('assets/vendor/mapir') }}/js/mapp.env.js"></script>
<script type="text/javascript" src="{{ asset('assets/vendor/mapir') }}/js/mapp.min.js"></script>

<script>
    $(document).ready(function(){
        //initialize map
        //32.63988080748667
        //53.29493522644044
        function moveMapToLocation(locationName,type,province = null) {
            var data = type ==='city' ? JSON.stringify({ text: locationName, $select:type, $filter: `province eq ${province}`}) : JSON.stringify({ text: locationName, $select:type});
            $.ajax({
                url: 'https://map.ir/search/v2/',
                method: 'POST',
                data: data,
                beforeSend: function (request) {
                    request.setRequestHeader('x-api-key', '{{config("app.map_api_key")}}');
                    request.setRequestHeader('content-type', 'application/json');
                },
                success: function (data) {
                    if (data.value && data.value.length > 0) {
                        let lat = data.value[0].geom.coordinates[1];
                        let lng = data.value[0].geom.coordinates[0];
                        map.map.flyTo([lat, lng], 12); // حرکت نرم به سمت مکان
                    }
                },
                error: function (err) {
                    console.error('خطا در جستجو:', err);
                }
            });
        }

// وقتی استان انتخاب شد
        $('#input-province').on('change', function () {
            let provinceName = $("#input-province option:selected").text();
            moveMapToLocation(provinceName,'province');
        });

// وقتی شهر انتخاب شد
        $('#input-city').on('change', function () {
            let cityName = $("#input-city option:selected").text();
            moveMapToLocation(cityName,'city',$("#input-province option:selected").text());
        });
        const latitude = $('input[name=latitude]').val() || 35.6897;
        const longitude = $('input[name=longitude]').val() || 51.3281;
        map = new Mapp({
            element: '#map',
            presets: {
                latlng: {
                    lat: latitude,
                    lng: longitude
                },
                zoom: 12
            },
            apiKey: '{{config('app.map_api_key')}}'
        });

        //set old marker
        map.addMarker({
            name: 'advanced-marker',
            latlng: {
                lat: latitude,
                lng: longitude
            },
            icon: map.icons.red,
            popup: false
        });
        // Force map to refresh tiles after a short delay
        setTimeout(function () {
            map.map.invalidateSize();
        }, 500);

        map.addLayers();
        //add marker to map
        map.map.on('click', function(e){
            map.addMarker({
                name: 'advanced-marker',
                latlng: {
                    lat: e.latlng.lat,
                    lng: e.latlng.lng
                },
                icon: map.icons.red,
                popup: false
            });
            $('input[name=latitude]').val(e.latlng.lat);
            $('input[name=longitude]').val(e.latlng.lng);
        });
        $("#input-province").selectize();
        $("#input-city").selectize();

        if($('#input-province').val() !== ""){
            getCities(true);
        }
        if($('input[name=is_presence]').is(':checked')){
            if($("input[name='is_presence']:checked").val()==1){
                $('.address_containerss').show(200);
            }else{
                $('.address_containerss').hide(200);

            }
        }

        $('input[name=is_presence]').on('change',function(){
            $('.address_containerss').toggle(200, function () {
                map.map.invalidateSize();
            });

        });



        //search object
        {{--const search = {--}}
            {{--params: {--}}
                {{--text: null--}}
            {{--},--}}
            {{--search: function(options, calback) {--}}
                {{--if (options.text === null || options.text === '') {--}}
                    {{--return null;--}}
                {{--}--}}
                {{--//prepare data--}}
                {{--const data = {};--}}
                {{--for (let key in options) {--}}
                    {{--if (options[key] !== null && options[key] !== '') {--}}
                        {{--data[key] = options[key];--}}
                    {{--}--}}
                {{--}--}}
                {{--calback(null); ///show results--}}
                {{--$.ajax({--}}
                    {{--url: `https://map.ir/search/v2/`,--}}
                    {{--data: JSON.stringify(data),--}}
                    {{--method: 'POST',--}}
                    {{--beforeSend: function(request) {--}}
                        {{--request.setRequestHeader('x-api-key', '{{config('app.map_api_key')}}');--}}
                        {{--request.setRequestHeader('content-type', 'application/json');--}}
                    {{--},--}}
                    {{--success: function(data, status) {--}}
                        {{--calback(data); ///show results--}}
                    {{--},--}}
                    {{--error: function(error) {--}}
                        {{--calback({ 'odata.count': 0, value: [] }); /// show results--}}
                    {{--}--}}
                {{--});--}}
            {{--},--}}
            {{--setParams: function(key, value, onUpdate, calback) {--}}
                {{--this.params[key] = value;--}}
                {{--if (onUpdate) {--}}
                    {{--this.search(this.params, calback);--}}
                {{--}--}}
            {{--}--}}
        {{--};--}}
        {{--function showResults(results) {--}}
            {{--if (results === null) {--}}
                {{--$('.search-results').text('در حال جستجو...');--}}
                {{--$('.search-results').show();--}}
            {{--} else {--}}
                {{--let count = results['odata.count'];--}}
                {{--if (count > 0) {--}}
                    {{--let html = '';--}}
                    {{--results['value'].forEach(function(item, index) {--}}
                        {{--html += `<div data-title="${item.title}" data-address="${--}}
                            {{--item.address--}}
                        {{--}" data-lat="${item.geom.coordinates[1]}" data-lon="${--}}
                            {{--item.geom.coordinates[0]--}}
                        {{--}" class="search-result-item">`;--}}
                        {{--html += `<p class="search-result-item-title"><img src="https://map.ir/css/images/marker-default-white.svg"/>${--}}
                            {{--item.title--}}
                        {{--}</p>`;--}}
                        {{--html += `<p class="search-result-item-address">${item.address}</p>`;--}}
                        {{--html += `</div>`;--}}
                    {{--});--}}

                    {{--//show results--}}
                    {{--$('.search-results').html(html);--}}
                    {{--$('.search-result-item').on('click', function(e) {--}}
                        {{--let lat = e.currentTarget.getAttribute('data-lat');--}}
                        {{--let lng = e.currentTarget.getAttribute('data-lon');--}}
                        {{--map.addMarker({--}}
                            {{--name: 'basic-marker',--}}
                            {{--latlng: {--}}
                                {{--lat,--}}
                                {{--lng--}}
                            {{--},--}}
                            {{--icon: map.icons.blue,--}}
                            {{--popup: false--}}
                        {{--});--}}
                        {{--map.map.setView({lat,lng},16);--}}
                    {{--});--}}
                    {{--$('.search-results').show();--}}
                {{--} else {--}}
                    {{--$('.clear-seach').show();--}}
                    {{--$('.search-results').html('<p>نتیجه ای یافت نشد</p>');--}}
                {{--}--}}
            {{--}--}}
        {{--}--}}
        // //text change event handling
        // $('#input-address').on('keyup paste', function(e) {
        //     let text = $('#input-address').val();
        //     if($('#input-province').val() !== ''){
        //         text = $('#input-province').text() + ' ' + text;
        //     }
        //     if (text.length > 1) {
        //         search.setParams('text', text, true, showResults);
        //     }
        // });
        //



    });


    let provinceElement = $('#input-province');
    let cityElement = $('#input-city');
    function getCities(init = false){
        $.ajax({
            url: `{{route('api.cities')}}`,
            type: "GET",
            data: {
                'province_id': provinceElement.val()
            },
            success: function(response){
                cityElement[0].selectize.setValue("");
                cityElement[0].selectize.clearOptions();
                if(response.ok) {
                    response.cities.forEach(function(city){
                        cityElement[0].selectize.addOption({value:city.id,text:city.name});
                    });
                }
                if(init){
                    cityElement[0].selectize.setValue(cityElement.attr('data-selected'));
                }
            },
            error: function (xhr){
                showError(xhr.status);
            }
        });
    }



</script>
