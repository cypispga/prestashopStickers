# Naklejki na zdjęciach produktów — productstickers 1.0.0

Moduł PrestaShop do nakładania graficznych naklejek (np. „Nowość”, „Promocja”, „Bestseller”, „Eko”) na zdjęcia produktów — na listach produktów, stronie produktu, w szybkim podglądzie i powiększeniu. Naklejki przypisujesz regułami: według kategorii, marek, cech, atrybutów, konkretnych produktów lub statusu (wyprzedaż, nowość, dostępność), z harmonogramem dat i priorytetami. Moduł nie modyfikuje plików zdjęć, rdzenia ani motywu.

Autor: [Cypis — moduły i sklepy PrestaShop na zamówienie](https://cypis.net)

Moduł przygotowany dla PrestaShop 8.2.0 i motywu dekoridum dziedziczącego po Classic.
Deklarowany zakres API: PrestaShop 1.7.8–9.x. Inne wersje i motywy wymagają testu integracyjnego, szczególnie selektorów galerii.

## Instalacja

1. W panelu PrestaShop: Moduły → Menedżer modułów → Załaduj moduł. Wskaż ZIP zawierający katalog productstickers.
2. Jeżeli katalog został już skopiowany do modules/productstickers, znajdź moduł „Naklejki na zdjęciach produktów” i kliknij Zainstaluj.
3. Otwórz Konfiguruj albo Katalog → Naklejki produktów.
4. W multistore wybierz jeden konkretny sklep.
5. Dodaj naklejkę, wgraj grafikę, ustaw pozycję i filtry. Użyj „Sprawdź dopasowane produkty”, następnie zapisz.
6. Odśwież witrynę. Jeśli sklep korzysta z zewnętrznej pamięci podręcznej HTML/CDN, wyczyść ją po instalacji.
7. Katalog uploads modułu musi być zapisywalny przez PHP. Pracownik musi mieć uprawnienia do zakładki Naklejki produktów.

## Możliwości

- Dowolna liczba niezależnych naklejek z obrazami PNG, WebP, JPG, GIF; najlepiej przezroczyste PNG/WebP.
- Pięć pozycji: cztery rogi i środek. Szerokość 5–70%, odstęp 0–20%, krycie 10–100%.
- Listy produktów, strona produktu, szybki podgląd, powiększenie i opcjonalne małe miniatury galerii.
- Kategorie z podkategoriami lub bez nich, marki, produkty po ID/nazwie/indeksie, wartości cech, wartości atrybutów.
- Wyszukiwarki reagują podczas pisania. Do 40 wyników jednocześnie; doprecyzuj zapytanie. Maksymalnie 200 wyborów w każdej grupie.
- Dodatkowe właściwości: flaga wyprzedaży, nowość, produkt wirtualny, dostępność do zamówienia.
- Reguły WSZYSTKIE / DOWOLNA, wykluczenia produktów, podgląd do 50 dopasowań z łączną liczbą.
- Aktywność, daty obowiązywania włącznie z datą końcową, priorytety i osobne reguły dla sklepów.

## Zasady dopasowania

W obrębie grupy działa LUB: wybór dwóch marek oznacza dowolną z tych marek. Między niepustymi grupami działa wybrany tryb WSZYSTKIE (ORAZ) albo DOWOLNA (LUB).
Przykład: kategorie „Tapety” + marka „X” w trybie WSZYSTKIE obejmą tylko tapety marki X.
ID produktu jest kolejną grupą warunków; aby dodać konkretne produkty poza wybraną kategorią, wybierz DOWOLNA.
Wykluczenia zawsze wygrywają. Brak filtrów wymaga świadomego zaznaczenia „Wszystkie produkty”.
Zaznaczenie tej opcji nie wyłącza już ustawionych filtrów.

Cechy i atrybuty są wybierane jako konkretne wartości. Wiele wybranych wartości w tej samej grupie oznacza LUB, także gdy należą do różnych cech.
Atrybut dopasowuje cały produkt mający taki wariant, niezależnie od wariantu aktualnie wybranego przez klienta.
„Wyprzedaż” dotyczy pola on_sale, a nie wszystkich cen promocyjnych.
„Nowy” używa ustawienia liczby dni nowości w PrestaShop.
Podgląd dopasowań obejmuje także nieaktywne produkty (oznaczone) i ignoruje daty oraz aktywność naklejki. Front pokazuje naklejki tylko aktywnych produktów i aktywnych reguł w danym terminie.

Dla każdej pozycji i kontekstu wyświetlania pokazywana jest jedna pasująca naklejka: najwyższy priorytet, potem najwyższe ID reguły. Można więc jednocześnie wyświetlić do pięciu naklejek bez nakładania kilku w jednym rogu.

## Integracja

Moduł nie modyfikuje plików zdjęć, rdzenia ani motywu. Nakładki działają w przeglądarce, nie pojawią się w plikach zdjęć pobieranych przez feedy, e-maile lub eksporty.
JavaScript wykrywa zdjęcia w strukturze Classic/dekoridum, obserwuje aktualizacje AJAX, zmianę zdjęcia, szybki podgląd i zmianę rozmiaru. Żądania dopasowania są grupowane do 100 produktów; wyniki są pamiętane przez czas oglądania strony.
Po zmianie reguły należy odświeżyć otwartą stronę sklepu.
Inny motyw może wymagać dostosowania selektorów w views/js/front.js.

## Dane i bezpieczeństwo

Reguły znajdują się w tabeli PREFIX_product_sticker z id_shop. Nie ma zmian w tabelach produktów.
Zapisy wymagają sesji pracownika, tokenu panelu i uprawnienia add/edit/delete.
Przesyłane obrazy są sprawdzane przez PHP, mają losowe nazwy i limit 4 MB, 6000 px na bok oraz 16 mln pikseli. SVG nie jest przyjmowane.
Usunięcie reguły i podmiana obrazu zachowują poprzednie pliki. Odinstalowanie usuwa tabelę reguł, a obrazy pozostają do ręcznego uporządkowania.
Przed odinstalowaniem wykonaj kopię tabeli i uploads, jeśli chcesz zachować konfigurację.

## Weryfikacja wydania

- Walidacja składni PHP i JavaScript.
- 23 testy logiki reguł na bazie testowej: AND/OR, wykluczenia, podkategorie, cechy, atrybuty, aktywność, multistore i walidacja danych.
- Testy przeglądarkowe interfejsu i nakładek na testowych danych.
- Nie przeprowadzono pełnej instalacji i testu zapisu w panelu działającego sklepu. Bezpośrednie połączenie z jego MySQL zostało odrzucone przez uprawnienia serwera.

Po instalacji sprawdź jedną naklejkę na kategorii, stronie produktu, powiększeniu, po zmianie zdjęcia i w szybkim podglądzie.

## Autor i wsparcie

Moduł stworzył **Cypis.net**. Projektujemy i wdrażamy sklepy internetowe oraz tworzymy moduły PrestaShop na zamówienie: integracje, automatyzacje i dopasowanie motywu do potrzeb sklepu.

Potrzebujesz dostosowania modułu do innego motywu, nowej funkcji albo pomocy przy wdrożeniu? Napisz: [cypis.net](https://cypis.net)# prestashopStickers
