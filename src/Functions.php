<?php
function calculatTotal($nbPlates, $date_start, $date_fin, $date_jour, $foodPrice){

    $a = new DateTime($date_start);
    $b = new DateTime($date_fin);
    $c = new DateTime($date_jour);
    
    $diff = (int) $a->diff($b)->format('%r%a');
    $days = $diff + 1;
    $meals = $days * $nbPlates;
    $base_price = $meals * $foodPrice;
    $gap = (int) $c->diff($a)->format('%r%a');

    $surgePrice = $base_price;

    if($gap >= 2 && $gap <= 4){
        $surgePrice += intdiv($base_price, 10);
    }
    $discount = $surgePrice;

    if($meals >= 100){
        $discount -= intdiv($surgePrice, 10);
    }
    $final = intdiv($discount + 99, 100) * 100;

    return $final;
}
