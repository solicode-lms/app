@php
    $isHidden = isset($options) && count($options) === 0 && in_array($type, ['Relation', 'ManyToOne', 'ManyToMany', 'Polymorphic']);
    $colClass = $type === 'DateRange' ? 'col-md-6 col-lg-5' : 'col-md-3';
@endphp
<div class="filter-field {{ $colClass }} mb-1 mt-1 {{ $isHidden ? 'd-none' : '' }}">
    @switch($type)
        @case('String')
            <input type="text" 
                   id="{{ $field }}" 
                   name="{{ $field }}" 
                   class="form-control form-control-sm" 
                   value="{{ request($field) }}" 
                   placeholder="{{ $placeholder ?? ucfirst(str_replace('_', ' ', $field)) }}">
            @break
            @case('Boolean')
            <select id="{{ $field }}" name="{{ $field }}"  data-label="{{$label}}"   class="form-select form-control form-control-sm select2" >
                <option value="">-- Tous --</option>
                <option value="1" {{ request($field) === '1' ? 'selected' : '' }}>Oui</option>
                <option value="0" {{ request($field) === '0' ? 'selected' : '' }}>Non</option>
            </select>
        @break
        @case('Date')
            <div class="input-group input-group-sm">
                <div class="input-group-prepend">
                    <span class="input-group-text">{{ $label }}</span>
                </div>
                <input type="date" 
                       id="{{ $field }}" 
                       name="{{ $field }}" 
                       class="form-control form-control-sm" 
                       value="{{ request($field) }}">
            </div>
            @break

        @case('DateRange')
            @php
                $startField = $options['start_field'] ?? $field;
                $endField = $options['end_field'] ?? 'date_fin';
            @endphp
            <div class="input-group input-group-sm filter-daterange-group" data-start-field="{{ $startField }}" data-end-field="{{ $endField }}">
                <div class="input-group-prepend">
                    <span class="input-group-text bg-white text-muted" title="{{ $label }}">
                        <i class="far fa-calendar-alt mr-1"></i>{{ $label }}
                    </span>
                </div>
                <input type="date"
                       id="{{ $startField }}"
                       name="{{ $startField }}"
                       class="form-control form-control-sm js-daterange-start"
                       value="{{ request($startField) }}"
                       aria-label="Date début"
                       title="Date début">
                <div class="input-group-prepend input-group-append">
                    <span class="input-group-text bg-light text-muted px-2">au</span>
                </div>
                <input type="date"
                       id="{{ $endField }}"
                       name="{{ $endField }}"
                       class="form-control form-control-sm js-daterange-end"
                       value="{{ request($endField) }}"
                       aria-label="Date fin"
                       title="Date fin">
                <div class="input-group-append">
                    <button type="button"
                            class="btn btn-default border dropdown-toggle px-2"
                            data-toggle="dropdown"
                            aria-haspopup="true"
                            aria-expanded="false"
                            title="Raccourcis de période">
                        <i class="fas fa-bolt text-muted"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-right">
                        <button type="button" class="dropdown-item small js-daterange-preset" data-preset="today">Aujourd'hui</button>
                        <button type="button" class="dropdown-item small js-daterange-preset" data-preset="week">Cette semaine</button>
                        <button type="button" class="dropdown-item small js-daterange-preset" data-preset="month">Ce mois</button>
                        <div class="dropdown-divider"></div>
                        <button type="button" class="dropdown-item small text-muted js-daterange-preset" data-preset="clear">Effacer la période</button>
                    </div>
                </div>
            </div>
            @break

        @case('ManyToOne')
            
            <select id="filter_{{ $field }}" name="{{ $field }}" class="form-select form-control form-control-sm select2"
                data-label="{{$label}}" 
                @if(!empty($targetDynamicDropdown)) data-target-dynamic-dropdown="{{ $targetDynamicDropdown }}" @endif
                @if(!empty($targetDynamicDropdownApiUrl)) data-target-dynamic-dropdown-api-url='{{$targetDynamicDropdownApiUrl}}' @endif
                @if(!empty($targetDynamicDropdownFilter)) data-target-dynamic-dropdown-filter='{{$targetDynamicDropdownFilter}}' @endif >
                


                <option value="">{{ $label }}</option>
                @foreach ($options as $option)
                    <option value="{{ $option['id'] }}" 
                            {{ request($field) == $option['id'] ? 'selected' : '' }}>
                        {{ $option['label'] }}
                    </option>
                @endforeach
            </select>
            @break
        @case('Relation')
        @php
            $hasColor = false;
        @endphp
        <select id="filter_{{ $field }}" 
        data-label="{{$label}}" 
        @if(!empty($targetDynamicDropdown)) data-target-dynamic-dropdown="{{ $targetDynamicDropdown }}" @endif
        @if(!empty($targetDynamicDropdownApiUrl)) data-target-dynamic-dropdown-api-url='{{$targetDynamicDropdownApiUrl}}' @endif
        @if(!empty($targetDynamicDropdownFilter)) data-target-dynamic-dropdown-filter='{{$targetDynamicDropdownFilter}}' @endif
        name="{{ $field }}" class="form-select form-control form-control-sm select2">
            <option value="">{{ $label }}</option>
            @foreach ($options as $option)
                @php
                    $color = null;
                    if (is_object($option['label']) && method_exists($option['label'], 'sysColor') && $option['label']->sysColor) {
                        $color = $option['label']->sysColor->hex;
                    }
                @endphp
                <option value="{{ $option['id'] }}" 
                        @if($color) data-color="{{ $color }}" @endif
                        {{ request($field) == $option['id'] ? 'selected' : '' }}>
                    {{ $option['label'] }}
                </option>
            @endforeach
        </select>
        @break
        @case('ManyToMany')
            <select id="filter_{{ $field }}"  
            data-label="{{$label}}" 
            name="{{ $field }}" 
            @if(!empty($targetDynamicDropdown)) data-target-dynamic-dropdown="{{ $targetDynamicDropdown }}" @endif
            @if(!empty($targetDynamicDropdownApiUrl)) data-target-dynamic-dropdown-api-url='{{$targetDynamicDropdownApiUrl}}' @endif
            @if(!empty($targetDynamicDropdownFilter)) data-target-dynamic-dropdown-filter='{{$targetDynamicDropdownFilter}}' @endif
            class="form-select form-control form-control-sm select2">
                <option value="">{{ $label }}</option>
                @foreach ($options as $option)
                    <option value="{{ $option['id'] }}" 
                            {{ request($field) == $option['id'] ? 'selected' : '' }}>
                        {{ $option['label'] }}
                    </option>
                @endforeach
            </select>
            @break
        @case('Polymorphic')
            <select id="{{ $field }}"  
            name="{{ $field }}" 
            @if(!empty($targetDynamicDropdown)) data-target-dynamic-dropdown="{{ $targetDynamicDropdown }}" @endif
            @if(!empty($targetDynamicDropdownApiUrl)) data-target-dynamic-dropdown-api-url='{{$targetDynamicDropdownApiUrl}}' @endif
            @if(!empty($targetDynamicDropdownFilter)) data-target-dynamic-dropdown-filter='{{$targetDynamicDropdownFilter}}' @endif
            class="form-select form-control form-control-sm select2">
                <option value="">{{ $label }}</option>
                @foreach ($options as $option)
                    <option value="{{ $option['id'] }}" 
                            {{ request($field) == $option['id'] ? 'selected' : '' }}>
                        {{ $option['label'] }}
                    </option>
                @endforeach
            </select>
            @break
    @endswitch
</div>
