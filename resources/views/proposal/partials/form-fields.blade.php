{{-- Champs de formulaire : accepte une liste de libellés (ancien format) ou de définitions riches. --}}
@foreach ($fields as $field)
  @php
    $rich = is_array($field);
    $label = $rich ? ($field['label'] ?? '') : (string) $field;
    $name = $rich && !empty($field['name']) ? $field['name'] : \Illuminate\Support\Str::slug($label);
    $type = $rich ? ($field['type'] ?? 'text') : (str_contains(mb_strtolower($label), 'email') ? 'email' : 'text');
    $placeholder = $rich ? ($field['placeholder'] ?? $label) : $label;
    $required = $rich && !empty($field['required']);
    $wide = $rich && !empty($field['full']);
  @endphp

  @if ($type === 'checkboxes')
    <fieldset class="pform__wide pform__checks" @if ($required) aria-required="true"@endif>
      <legend>{{ $label }}</legend>
      <div class="pform__checklist">
        @foreach ($field['options'] as $option)
          <label class="pform__check"><input type="checkbox" name="{{ $name }}[]" value="{{ $option }}"><span>{{ $option }}</span></label>
        @endforeach
      </div>
    </fieldset>
  @elseif ($type === 'consent')
    <label class="pform__consent{{ $wide ? ' pform__wide' : '' }}">
      <input type="checkbox" name="{{ $name }}" value="1" @if ($required) required @endif>
      <span>{!! $field['text'] !!}</span>
    </label>
  @else
    <label class="{{ $wide ? 'pform__wide' : '' }}">
      <span>{{ $label }}</span>
      @if ($type === 'textarea')
        <textarea name="{{ $name }}" rows="{{ $field['rows'] ?? 3 }}" placeholder="{{ $placeholder }}" @if (!empty($field['maxlength'])) maxlength="{{ $field['maxlength'] }}"@endif @if ($required) required @endif></textarea>
      @elseif ($type === 'select')
        @php
          $selectOptions = $field['options'];
          $isMap = !array_is_list($selectOptions);
          $placeholder = array_key_exists('placeholder', $field) ? $field['placeholder'] : 'Choisir…';
        @endphp
        <select name="{{ $name }}" @if (!empty($field['depends'])) data-depends-on="{{ $field['depends'] }}"@endif @if ($required) required @endif>
          @if ($placeholder !== false)<option value="" @if ($field['placeholder_disabled'] ?? true) disabled @endif selected>{{ $placeholder }}</option>@endif
          @foreach ($selectOptions as $key => $option)
            @if (is_array($option))
              @php $optValue = $option['value']; $optLabel = $option['label']; $optData = $option['data'] ?? []; @endphp
            @elseif ($isMap)
              @php $optValue = $key; $optLabel = $option; $optData = []; @endphp
            @else
              @php $optValue = $option; $optLabel = $option; $optData = []; @endphp
            @endif
            <option value="{{ $optValue }}" @foreach ($optData as $dataKey => $dataValue) data-{{ $dataKey }}="{{ $dataValue }}" @endforeach>{{ $optLabel }}</option>
          @endforeach
        </select>
      @elseif ($type === 'file')
        <span class="pform__file{{ $wide ? ' pform__wide' : '' }}" data-file-field>
          <span class="pform__file-icon" aria-hidden="true">📎</span>
          <span class="pform__file-copy">
            <b>Choisir un fichier</b>
            <small data-file-name>Aucun fichier sélectionné</small>
          </span>
          <span class="pform__file-btn" aria-hidden="true">Parcourir</span>
          <input class="pform__file-input" type="file" name="{{ $name }}" accept="{{ $field['accept'] ?? '' }}" @if ($required) required @endif>
        </span>
      @else
        <input type="{{ $type }}" name="{{ $name }}" placeholder="{{ $placeholder }}" @if (!empty($field['autocomplete'])) autocomplete="{{ $field['autocomplete'] }}"@endif @if ($required) required @endif>
      @endif
      @if (!empty($field['note']))<small class="pform__hint">{{ $field['note'] }}</small>@endif
    </label>
  @endif
@endforeach
