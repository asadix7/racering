@props(['id','name','label','items'=>[],'endpoint'=>null,'value'=>'','selectedLabel'=>'','game'=>'','required'=>false])
<div {{ $attributes->class('ui-team-picker') }} x-data="atoritTeamPicker" x-on:atorit:picker-restore="restore($event.detail)" x-on:atorit:picker-game="setGame($event.detail)" data-picker-endpoint="{{ $endpoint }}" data-picker-game="{{ $game }}" data-picker-value="{{ $value }}" data-picker-label="{{ $selectedLabel }}" data-picker-items="{{ json_encode($items,JSON_THROW_ON_ERROR) }}">
    <label class="ui-field-label" for="{{ $id }}">{{ $label }}</label>
    <input id="{{ $id }}" class="ui-control" name="{{ $name }}" value="{{ $value }}" x-bind:name="ready ? null : '{{ $name }}'" x-model="term" @if($required) required @endif
        role="combobox" aria-autocomplete="list" aria-expanded="false" x-bind:aria-expanded="open ? 'true' : 'false'"
        aria-controls="{{ $id }}-options" x-bind:aria-activedescendant="open && active >= 0 ? '{{ $id }}-option-'+active : null"
        autocomplete="off" placeholder="نام تیم را جستجو کنید"
        maxlength="100" dir="auto" x-on:input="search()" x-on:focus="search()" x-on:keydown.down.prevent="move(1)" x-on:keydown.up.prevent="move(-1)" x-on:keydown.enter="chooseActive($event)" x-on:keydown.escape.stop="close()" x-on:blur="close()" />
    <input type="hidden" name="{{ $name }}" disabled x-bind:disabled="!ready" x-bind:value="selected">
    <div x-cloak x-show="open">
        <p class="ui-muted" role="status" x-show="loading || waiting">در حال جستجو…</p>
        <p class="ui-error" role="alert" x-show="error" x-text="error"></p>
        <p class="ui-muted" role="status" x-show="!loading && !waiting && !error && !results.length"><span x-text="$root.dataset.pickerEndpoint && term.trim().length < 2 ? 'حداقل دو حرف وارد کنید.' : 'تیمی پیدا نشد.'"></span></p>
        <ul id="{{ $id }}-options" role="listbox" aria-label="{{ $label }}" class="ui-team-picker-list" x-show="results.length">
            <template x-for="(item,index) in results" :key="item.value">
                <li role="option" :id="'{{ $id }}-option-'+index" :aria-selected="active===index ? 'true' : 'false'" class="ui-team-picker-option" x-on:mousedown.prevent x-on:click="choose(item)">
                    <template x-if="item.avatar"><img :src="item.avatar" alt=""></template>
                    <span x-show="!item.avatar" class="ui-avatar" data-size="sm" aria-hidden="true" x-text="item.label.slice(0,1)"></span>
                    <span><strong x-text="item.label"></strong> <small class="ui-muted" x-text="item.game"></small></span>
                </li>
            </template>
        </ul>
    </div>
</div>
