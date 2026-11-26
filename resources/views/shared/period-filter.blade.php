<form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
    @foreach (request()->except(['period', 'from', 'to', 'page']) as $key => $value)
        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
    @endforeach
    <select name="period" class="form-select form-select-sm bg-dark text-light border-secondary" style="width:auto"
        onchange="document.getElementById('customRange').classList.toggle('d-none', this.value !== 'custom'); if (this.value !== 'custom') this.form.submit()">
        @foreach (['7' => 'Last 7 days', '30' => 'Last 30 days', '90' => 'Last 90 days', '365' => 'Last 12 months', 'custom' => 'Custom range'] as $value => $label)
            <option value="{{ $value }}" @selected((string) $period === (string) $value)>{{ $label }}</option>
        @endforeach
    </select>
    <span id="customRange" class="d-flex gap-2 {{ $period === 'custom' ? '' : 'd-none' }}">
        <input type="date" name="from" value="{{ $from->toDateString() }}" class="form-control form-control-sm bg-dark text-light border-secondary">
        <input type="date" name="to" value="{{ $to->toDateString() }}" class="form-control form-control-sm bg-dark text-light border-secondary">
        <button class="btn btn-sm btn-main">Apply</button>
    </span>
</form>
