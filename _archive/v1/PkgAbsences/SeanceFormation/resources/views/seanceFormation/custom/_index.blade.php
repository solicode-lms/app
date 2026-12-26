@extends('PkgAbsences::seanceFormation._index')

@section('seanceFormation-crud-header')
@parent
@if(!($isMany ?? false))
    <div class="container-fluid mb-2 d-flex justify-content-end">
        <x-guide-aide-button />
    </div>
@endif
<script>
    (function () {
        const list = window.crudModalManagersConfig || [];
        list.filter(cfg => cfg && cfg.entity_name === 'seanceFormation').forEach(cfg => {
            cfg.tableRefreshInterval = @json($tableRefreshInterval ?? null);
            cfg.afterCreateAction = 'show';
            cfg.edit_has_many = false;
        });

        function formatIsoDate(date) {
            const y = date.getFullYear();
            const m = String(date.getMonth() + 1).padStart(2, '0');
            const d = String(date.getDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        }

        function syncRangeBounds($group) {
            const $start = $group.find('.js-daterange-start');
            const $end = $group.find('.js-daterange-end');
            const startVal = $start.val();
            const endVal = $end.val();

            $end.attr('min', startVal || '');
            $start.attr('max', endVal || '');
        }

        $(function () {
            const $form = $('#seanceFormation-crud-filter-form');
            if (!$form.length) return;

            $form.find('.filter-daterange-group').each(function () {
                syncRangeBounds($(this));
            });

            $form.off('input.sfDateFilter').on('input.sfDateFilter', '#date_seance', function () {
                if ($(this).val()) {
                    const $group = $form.find('.filter-daterange-group');
                    $group.find('.js-daterange-start, .js-daterange-end').val('');
                    syncRangeBounds($group);
                }
            });

            $form.off('input.sfDateRange').on('input.sfDateRange', '.js-daterange-start, .js-daterange-end', function () {
                const $input = $(this);
                const $group = $input.closest('.filter-daterange-group');
                const $start = $group.find('.js-daterange-start');
                const $end = $group.find('.js-daterange-end');

                if ($start.val() && $end.val() && $start.val() > $end.val()) {
                    if ($input.hasClass('js-daterange-start')) {
                        $end.val($start.val());
                    } else {
                        $start.val($end.val());
                    }
                }

                if ($start.val() || $end.val()) {
                    $form.find('#date_seance').val('');
                }

                syncRangeBounds($group);
            });

            $form.off('click.sfDatePreset').on('click.sfDatePreset', '.js-daterange-preset', function (e) {
                e.preventDefault();
                const preset = $(this).data('preset');
                const $group = $(this).closest('.filter-daterange-group');
                const $start = $group.find('.js-daterange-start');
                const $end = $group.find('.js-daterange-end');
                const now = new Date();
                let startStr = '';
                let endStr = '';

                if (preset === 'today') {
                    startStr = endStr = formatIsoDate(now);
                } else if (preset === 'week') {
                    const day = now.getDay() || 7;
                    const monday = new Date(now);
                    monday.setDate(now.getDate() - (day - 1));
                    const sunday = new Date(monday);
                    sunday.setDate(monday.getDate() + 6);
                    startStr = formatIsoDate(monday);
                    endStr = formatIsoDate(sunday);
                } else if (preset === 'month') {
                    const first = new Date(now.getFullYear(), now.getMonth(), 1);
                    const last = new Date(now.getFullYear(), now.getMonth() + 1, 0);
                    startStr = formatIsoDate(first);
                    endStr = formatIsoDate(last);
                }

                $form.find('#date_seance').val('');
                $start.val(startStr);
                $end.val(endStr);
                syncRangeBounds($group);
                $start.trigger('input');
            });
        });
    })();
</script>
@endsection
