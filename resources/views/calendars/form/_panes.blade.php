<div class="tab-pane pane-calendar {{ (request()->get('tab') == 'form-calendar' ? ' active' : '') }}" id="form-calendar">
    @include('calendars.form._calendar')
</div>
<div class="tab-pane pane-eras {{ (request()->get('tab') == 'form-eras' ? ' active' : '') }}" id="form-eras">
    @include('calendars.form._eras')
</div>
<div class="tab-pane pane-leap-years {{ (request()->get('tab') == 'form-leap-years' ? ' active' : '') }}" id="form-leap-years">
    @include('calendars.form._leap_years')
</div>
<div class="tab-pane pane-months {{ (request()->get('tab') == 'form-months' ? ' active' : '') }}" id="form-months">
    @include('calendars.form._months')
</div>
<div class="tab-pane pane-weeks {{ (request()->get('tab') == 'form-weeks' ? ' active' : '') }}" id="form-weeks">
    @include('calendars.form._weeks')
</div>
<div class="tab-pane pane-moons {{ (request()->get('tab') == 'form-moons' ? ' active' : '') }}" id="form-moons">
    @include('calendars.form._moons')
</div>
<div class="tab-pane pane-seasons {{ (request()->get('tab') == 'form-seasons' ? ' active' : '') }}" id="form-seasons">
    @include('calendars.form._seasons')
</div>
