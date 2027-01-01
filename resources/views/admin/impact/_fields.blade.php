<label>Valeur<input name="value" value="{{ old('value', $f?->value) }}" maxlength="40" required placeholder="300+"></label>
<label>Libellé<input name="label" value="{{ old('label', $f?->label) }}" maxlength="120" required placeholder="participantes"></label>
<label>Période<input name="period" value="{{ old('period', $f?->period) }}" maxlength="80" placeholder="Paris-Vélizy 2026"></label>
<label>Source (obligatoire)<input name="source" value="{{ old('source', $f?->source) }}" maxlength="200" required placeholder="Pointage des badges à l’entrée"></label>
<label>Vérifié le<input type="date" name="verified_at" value="{{ old('verified_at', $f?->verified_at?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}" required></label>
<label>Icône (émoji)<input name="icon" value="{{ old('icon', $f?->icon) }}" maxlength="16" placeholder="👩‍💻"></label>
<label>Ordre<input type="number" name="position" min="0" max="999" value="{{ old('position', $f?->position ?? 0) }}"></label>
<label class="consent"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $f?->is_published))> Publier ce chiffre</label>
