@props(['items','current'=>1,'label'=>'مراحل'])
<ol aria-label="{{ $label }}" {{ $attributes->class('ui-kit-steps') }}>
    @foreach ($items as $item)
        <li @if ($loop->iteration === $current) aria-current="step" @endif data-complete="{{ $loop->iteration < $current ? 'true' : 'false' }}"><span aria-hidden="true">{{ $loop->iteration }}</span><span>{{ $item }}</span></li>
    @endforeach
</ol>
