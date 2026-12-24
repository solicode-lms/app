@php
    $fieldName = $entity->name ?? '';
    $primaryKey = '';
    $fallbackKey = '';

    switch ($entity->data_type ?? '') {
        case 'ManyToOne':
            $target = $entity->eRelationship?->targetEModel;
            if ($target && $target->ePackage) {
                $primaryKey = $target->ePackage->name . '::' . lcfirst($target->name) . '.plural';
                $fallbackKey = 'Core::msg.' . lcfirst($target->name) . '.plural';
            }
            break;

        case 'HasMany':
            $source = $entity->eRelationship?->sourceEModel;
            if ($source && $source->ePackage) {
                $primaryKey = $source->ePackage->name . '::' . lcfirst($source->name) . '.plural';
                $fallbackKey = 'Core::msg.' . lcfirst($source->name) . '.plural';
            }
            break;

        default:
            if ($entity->eModel && $entity->eModel->ePackage) {
                $primaryKey = $entity->eModel->ePackage->name . '::' . lcfirst($entity->eModel->name) . '.' . $fieldName;
                $fallbackKey = 'Core::msg.' . $fieldName;
            }
            break;
    }

    $label = ($primaryKey !== '' && __($primaryKey) !== $primaryKey)
        ? __($primaryKey)
        : (($fallbackKey !== '' && __($fallbackKey) !== $fallbackKey) ? __($fallbackKey) : $fieldName);
@endphp

{{ ucfirst($label) }}
