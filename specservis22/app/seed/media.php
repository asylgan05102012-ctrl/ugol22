<?php
// Фото и видео клиента по этапам. Новые добавляются в админке.
$r = [];
foreach ([
  ['photo', 'base/korpus-podshipnikov.webp', 1125, 1500, 'w1', 'Деталь на стойках: износились места под подшипники', 0, ''],
  ['photo', 'base/diagnostika.webp', 1125, 1500, 'w1', 'Диагностика', 0, ''],
  ['photo', 'base/centrirovanie.webp', 1125, 1500, 'w1', 'Выставляем центр по индикатору', 0, ''],
  ['video', 'base/vyravnivanie.mp4', 600, 1066, 'w1', 'Выравниваем поверхность', 0, 'base/vyravnivanie-kadr.webp'],
  ['video', 'base/naplavka.mp4', 600, 1066, 'w1', 'Наплавляем металл', 0, 'base/naplavka-kadr.webp'],
  ['video', 'base/rastochka.mp4', 600, 1066, 'w1', 'Растачиваем', 0, 'base/rastochka-kadr.webp'],
  ['video', 'base/obrabotka.mp4', 600, 1066, 'w1', 'Обрабатываем в заводской размер', 0, 'base/obrabotka-kadr.webp'],
  ['photo', 'base/svarka-kovsha.webp', 1440, 1410, 'w2', 'Сварочные работы, готовим ковш к расточке', 0, ''],
  ['video', 'base/rastochka-kovsha.mp4', 600, 1066, 'w2', 'Растачиваем под один размер, убираем эллипс', 0, 'base/rastochka-kovsha-kadr.webp'],
  ['photo', 'base/stanok-obshchij-vid.webp', 1125, 1500, 'w3', 'Станок закреплён на проушине', 0, ''],
  ['photo', 'base/stanok-na-proushine.webp', 1125, 1500, 'w3', 'Опоры и привод крупно', 0, ''],
  ['photo', 'base/vystavlenie-shchupom.webp', 1440, 1440, 'w3', 'Проверяем зазоры щупом', 0, ''],
  ['photo', 'base/borshtanga-cherez-proushiny.webp', 1125, 1500, 'w3', 'Борштанга проходит через отверстия', 0, ''],
  ['photo', 'base/rastochka-na-tehnike.webp', 1125, 1500, 'w3', 'Мастер настраивает станок', 0, ''],
  ['photo', 'base/proushina-do.webp', 1125, 1500, 'w3', 'До: рваный край отверстия', 0, ''],
  ['photo', 'base/proushina-posle.webp', 1125, 1500, 'w3', 'После: ровная чистая поверхность', 0, ''],
  ['photo', 'base/gotovoe-otverstie.webp', 1125, 1500, 'w3', 'Готовое отверстие', 0, ''],
  ['photo', 'base/opora-krupno.webp', 1125, 1500, 'w3', 'Вид сквозь опору станка', 0, ''],
] as $i => $m) $r[] = ['id' => 'm' . ($i + 1), 'slug' => 'm' . ($i + 1), 'type' => $m[0], 'file' => $m[1], 'w' => $m[2], 'h' => $m[3], 'product' => $m[4], 'caption' => $m[5], 'hero' => $m[6], 'poster' => $m[7], 'date' => '2026-12-24', 'sort' => ($i + 1) * 10, 'published' => 1];
return $r;
