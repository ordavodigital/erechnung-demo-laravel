@use('App\Data\Unit')
@php
    $base = "lines[{$index}]";
    $errorKey = fn (string $field) => is_int($index) ? "lines.{$index}.{$field}" : null;
    $invalid = fn (string $field) => $errorKey($field) !== null && $errors->has($errorKey($field));
@endphp
<tr class="line-row">
    <td class="col-pos line-number">{{ is_int($index) ? $index + 1 : '' }}</td>
    <td>
        <label class="visually-hidden" for="{{ $base }}-name">Bezeichnung</label>
        <input id="{{ $base }}-name" name="{{ $base }}[name]" value="{{ $line['name'] ?? '' }}" maxlength="200" required
               @if ($invalid('name')) aria-invalid="true" @endif>
    </td>
    <td class="col-num">
        <label class="visually-hidden" for="{{ $base }}-quantity">Menge</label>
        <input id="{{ $base }}-quantity" name="{{ $base }}[quantity]" value="{{ $line['quantity'] ?? '' }}" inputmode="decimal" required
               class="num" @if ($invalid('quantity')) aria-invalid="true" @endif>
    </td>
    <td>
        <label class="visually-hidden" for="{{ $base }}-unit">Einheit</label>
        <select id="{{ $base }}-unit" name="{{ $base }}[unit]" @if ($invalid('unit')) aria-invalid="true" @endif>
            @foreach (Unit::cases() as $unit)
                <option value="{{ $unit->value }}" @selected(($line['unit'] ?? '') === $unit->value)>{{ $unit->label() }}</option>
            @endforeach
        </select>
    </td>
    <td class="col-num">
        <label class="visually-hidden" for="{{ $base }}-unit_price">Einzelpreis</label>
        <input id="{{ $base }}-unit_price" name="{{ $base }}[unit_price]" value="{{ $line['unit_price'] ?? '' }}" inputmode="decimal" required
               class="num" @if ($invalid('unit_price')) aria-invalid="true" @endif>
    </td>
    <td>
        <label class="visually-hidden" for="{{ $base }}-vat_rate">USt.-Satz</label>
        <select id="{{ $base }}-vat_rate" name="{{ $base }}[vat_rate]" @if ($invalid('vat_rate')) aria-invalid="true" @endif>
            @foreach (['19' => '19 %', '7' => '7 %', '0' => '0 %'] as $rate => $label)
                <option value="{{ $rate }}" @selected((string) ($line['vat_rate'] ?? '') === (string) $rate)>{{ $label }}</option>
            @endforeach
        </select>
    </td>
    <td>
        <button type="button" class="icon-button remove-line" title="Position entfernen" aria-label="Position entfernen">×</button>
    </td>
</tr>
