<?php
/* Publicaciones de ejemplo: se cargan solo la primera vez, cuando no existe datos/muro.json */
$dia = 86400;

return [
    ['nombre' => 'Freeper',    'frase' => 'Vimos salir el sol y nadie quería irse a la casa.', 'foto' => 'gallery/img-04.webp', 'saludes' => 10, 'hace' => 2 * $dia, 'portada' => true],
    ['nombre' => 'Howbar',     'frase' => 'Tres meses entrenando para este levantamiento. Salió.', 'foto' => 'gallery/img-05.webp', 'saludes' => 7, 'hace' => 5 * 3600],
    ['nombre' => 'Luxury',     'frase' => 'Arreglé la bici solo. Me demoré tres horas y sobró un tornillo.', 'foto' => '', 'saludes' => 9, 'hace' => 9 * 3600],
    ['nombre' => 'Vero-Blair', 'frase' => 'Primera vez en globo, con todo el miedo del mundo.', 'foto' => 'gallery/img-19.webp', 'saludes' => 4, 'hace' => 26 * 3600],
    ['nombre' => 'Freeper',    'frase' => 'Le hicimos alas a mi hermano y no se las quiere sacar.', 'foto' => 'gallery/img-14.webp', 'saludes' => 10, 'hace' => 3 * $dia],
    ['nombre' => 'Howbar',     'frase' => 'Guitarra, frazada y los de siempre.', 'foto' => 'gallery/img-09.webp', 'saludes' => 3, 'hace' => 4 * $dia],
    ['nombre' => 'Vero-Blair', 'frase' => 'Aprendí a hacer pan. El quinto por fin subió.', 'foto' => '', 'saludes' => 5, 'hace' => 4.5 * $dia],
    ['nombre' => 'Luxury',     'frase' => 'Reencuentro después de dos años.', 'foto' => 'gallery/img-18.webp', 'saludes' => 6, 'hace' => 5 * $dia],
    ['nombre' => 'Freeper',    'frase' => 'Quedamos con color hasta en las orejas.', 'foto' => 'gallery/img-02.webp', 'saludes' => 8, 'hace' => 6 * $dia],
    ['nombre' => 'Howbar',     'frase' => 'Esta quedó pendiente para que pruebes la revisión.', 'foto' => 'gallery/img-11.webp', 'saludes' => 0, 'hace' => 3600, 'estado' => 'pendiente'],
];
