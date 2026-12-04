<div id="ps-app" data-token="{$ps_token|escape:'htmlall':'UTF-8'}" data-api="{$ps_api|escape:'htmlall':'UTF-8'}" data-images="{$ps_images|escape:'htmlall':'UTF-8'}">
{if !$ps_single}
<div class="alert alert-warning">Wybierz jeden sklep w przełączniku multistore, aby zarządzać jego naklejkami.</div>
{else}
<header class="ps-header"><div><span class="ps-eyebrow">KATALOG / NAKLEJKI</span><h1>Naklejki na zdjęciach</h1><p>Własne grafiki. Precyzyjne reguły. Pięć pozycji na zdjęciu.</p></div><button type="button" id="ps-new" class="btn btn-primary">+ Nowa naklejka</button></header>
<div id="ps-message" role="status" aria-live="polite"></div>
<div class="ps-layout">
<aside class="ps-sidebar"><label for="ps-filter">Twoje naklejki</label><input id="ps-filter" class="form-control" placeholder="Szukaj po nazwie…"><div id="ps-rules"></div></aside>
<form id="ps-form" class="ps-editor" enctype="multipart/form-data">
<input type="hidden" name="id" value="0">
<div class="ps-card"><h2>1. Obraz i pozycja</h2><div class="ps-columns"><div>
<label>Nazwa naklejki<input name="name" class="form-control" maxlength="160" required placeholder="np. Nowa kolekcja"></label>
<label>Obraz PNG, WebP, JPG lub GIF<input type="file" name="image" accept="image/png,image/webp,image/jpeg,image/gif"></label><p class="ps-help">Do 4 MB. Najlepiej PNG lub WebP z przezroczystym tłem.</p>
<label class="ps-check"><input type="checkbox" name="active" checked> Naklejka aktywna</label>
<label>Pozycja<select name="position" class="form-control"><option value="top-left">Lewy górny róg</option><option value="top-right">Prawy górny róg</option><option value="center">Środek</option><option value="bottom-left">Lewy dolny róg</option><option value="bottom-right">Prawy dolny róg</option></select></label>
<div class="ps-three"><label>Szerokość (%)<input class="form-control" type="number" name="width" min="5" max="70" value="25"></label><label>Odstęp (%)<input class="form-control" type="number" name="offset" min="0" max="20" value="3"></label><label>Krycie (%)<input class="form-control" type="number" name="opacity" min="10" max="100" value="100"></label></div>
</div><div><div id="ps-stage" aria-label="Podgląd pozycji naklejki"><div class="ps-sample">Zdjęcie<br>produktu</div><img id="ps-preview-image" alt="Podgląd naklejki" hidden></div><p class="ps-help">Rozmiar i odstęp są proporcjonalne do zdjęcia produktu.</p></div></div></div>
<div class="ps-card"><h2>2. Dopasowanie produktów</h2>
<label>Sposób łączenia grup filtrów<select class="form-control" name="mode"><option value="all">WSZYSTKIE — np. kategoria ORAZ marka</option><option value="any">DOWOLNA — np. kategoria LUB marka</option></select></label>
<p class="ps-help">W obrębie jednej grupy wystarczy jedna wybrana wartość. Puste grupy są pomijane. Atrybut pasuje, gdy produkt ma dowolny wariant z tą wartością; naklejka dotyczy całego produktu.</p>
<label class="ps-check"><input type="checkbox" name="all_products"> Zezwól na wszystkie produkty, gdy żaden filtr nie jest wybrany</label>
<div id="ps-pickers" class="ps-columns"></div>
<label class="ps-check"><input type="checkbox" name="descendants" checked> Uwzględniaj podkategorie wybranych kategorii</label>
<fieldset class="ps-flags"><legend>Właściwości produktu</legend><label><input type="checkbox" name="flag" value="on_sale"> Flaga „Wyprzedaż”</label><label><input type="checkbox" name="flag" value="new"> Nowy produkt</label><label><input type="checkbox" name="flag" value="virtual"> Wirtualny</label><label><input type="checkbox" name="flag" value="orderable"> Dostępny do zamówienia</label></fieldset>
<p class="ps-help">„Wyprzedaż” oznacza flagę produktu, a nie dowolną obniżkę ceny. „Nowy” korzysta z liczby dni ustawionej w sklepie. Wykluczenia mają zawsze pierwszeństwo.</p>
<button type="button" id="ps-match" class="btn btn-default">Sprawdź dopasowane produkty</button><div id="ps-matches" aria-live="polite"></div>
</div>
<div class="ps-card"><h2>3. Wyświetlanie i harmonogram</h2>
<div class="ps-flags"><label><input type="checkbox" name="listing" checked> Listy produktów</label><label><input type="checkbox" name="detail" checked> Strona produktu, szybki podgląd i powiększenie</label><label><input type="checkbox" name="thumbnails"> Także małe miniatury galerii</label></div>
<div class="ps-three"><label>Od dnia<input class="form-control" type="date" name="start"></label><label>Do dnia (włącznie)<input class="form-control" type="date" name="end"></label><label>Priorytet<input class="form-control" type="number" name="priority" min="-100000" max="100000" value="0"></label></div>
<p class="ps-help">Puste daty oznaczają brak ograniczenia. Daty według strefy czasowej sklepu. Jeśli kilka naklejek zajmuje tę samą pozycję, wygrywa najwyższy priorytet; przy remisie nowsza reguła.</p></div>
<div class="ps-actions"><button id="ps-save" class="btn btn-primary" type="submit">Zapisz naklejkę</button><button id="ps-delete" class="btn btn-danger" type="button" hidden>Usuń naklejkę</button><span id="ps-save-state"></span></div>
</form></div>
{/if}
<footer class="ps-brand-footer">Moduł stworzony przez <a href="https://cypis.net/" target="_blank" rel="noopener noreferrer">cypis.net</a> — praktyczne rozwiązania dla Twojego sklepu. </footer>
</div>
