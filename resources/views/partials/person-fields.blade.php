<label>Name<input name="name" value="{{ $p?->name }}" maxlength="60" required autocomplete="off"></label>
<label>Mobile number<input name="phone" value="{{ $p?->phone }}" type="tel" inputmode="numeric" maxlength="15" required autocomplete="off"></label>
<label>Role <span class="opt">Optional</span><input name="job" value="{{ $p?->job }}" maxlength="60" list="jobs" placeholder="Site supervisor" autocomplete="off"></label>
<label class="switch"><input type="checkbox" name="reports" value="1" @checked($p ? $p->reports : true)><span>Sends a daily report</span></label>
<label class="switch"><input type="checkbox" name="is_admin" value="1" @checked($p?->is_admin)><span>Manager<small>Can see everyone’s reports and manage people.</small></span></label>
