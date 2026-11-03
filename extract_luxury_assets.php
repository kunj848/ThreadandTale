<?php
$src = 'C:/Users/Kunj_Khatri/.gemini/antigravity/brain/4fd182bd-38a2-4ca1-a359-d54547b2736a/.user_uploaded/media_1793603664320_f9b2ac34.jpg';
$im = imagecreatefromjpeg($src);
$w = imagesx($im); // 682
$h = imagesy($im); // 1024

// 1. Hero Model Photo (x: 320 to 682, y: 55 to 295)
$hero_crop = imagecrop($im, ['x' => 310, 'y' => 50, 'width' => 372, 'height' => 245]);
if ($hero_crop) {
    imagejpeg($hero_crop, 'assets/images/threadtale_hero_editorial.jpg', 96);
    imagedestroy($hero_crop);
    echo "Hero editorial cropped successfully!\n";
}

// 2. Festive Collection Banner (y: 605 to 715, full width approx x: 35 to 647)
$festive_crop = imagecrop($im, ['x' => 34, 'y' => 603, 'width' => 614, 'height' => 112]);
if ($festive_crop) {
    imagejpeg($festive_crop, 'assets/images/threadtale_festive_banner.jpg', 96);
    imagedestroy($festive_crop);
    echo "Festive banner cropped successfully!\n";
}

// 3. Customer Testimonial Avatar (x: 200, y: 770, w: 42, h: 42)
$cust_crop = imagecrop($im, ['x' => 200, 'y' => 770, 'width' => 45, 'height' => 45]);
if ($cust_crop) {
    imagejpeg($cust_crop, 'assets/images/testimonial_riya.jpg', 96);
    imagedestroy($cust_crop);
    echo "Testimonial avatar cropped successfully!\n";
}

imagedestroy($im);

