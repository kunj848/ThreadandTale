<?php
// ==============================================================================
// Thread & Tale - AI Fashion Spell Checker & Product Name Normalizer
// Corrects spelling mistakes, typos, transliterated terms (e.g. blzer->Blazer, tishrt->T-Shirt, kurty->Kurti),
// and formats into proper title case with luxury fashion naming standards.
// ==============================================================================

header('Content-Type: application/json; charset=UTF-8');

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$query = trim($_POST['name'] ?? $input['name'] ?? $_GET['name'] ?? '');

if (empty($query)) {
    echo json_encode(['success' => false, 'corrected' => '', 'original' => '']);
    exit;
}

// 1. Comprehensive Fashion & Garment Spell Correction Dictionary
$dictionary = [
    // Tops & Shirts
    'tishrt' => 'T-Shirt',
    'tishirt' => 'T-Shirt',
    'tishart' => 'T-Shirt',
    'tishrt' => 'T-Shirt',
    't-shrt' => 'T-Shirt',
    'tshrt' => 'T-Shirt',
    'tshirt' => 'T-Shirt',
    'tee' => 'Tee',
    'shrt' => 'Shirt',
    'shart' => 'Shirt',
    'shirtt' => 'Shirt',
    'pllo' => 'Polo',
    'polo' => 'Polo',

    // Blazers & Suits
    'blzer' => 'Blazer',
    'blazr' => 'Blazer',
    'blaizer' => 'Blazer',
    'belzer' => 'Blazer',
    'blazer' => 'Blazer',
    'blezer' => 'Blazer',
    'blezar' => 'Blazer',
    'balesar' => 'Balesar',
    'balesur' => 'Balesar',
    'sut' => 'Suit',
    'siut' => 'Suit',
    'suit' => 'Suit',
    'tux' => 'Tuxedo',
    'tuxido' => 'Tuxedo',
    'tuxedo' => 'Tuxedo',
    'waistcot' => 'Waistcoat',
    'waistcoat' => 'Waistcoat',
    'cot' => 'Coat',
    'coat' => 'Coat',
    'jackt' => 'Jacket',
    'jaket' => 'Jacket',
    'jacket' => 'Jacket',

    // Ethnic & Traditional Wear
    'kurti' => 'Kurti',
    'kurty' => 'Kurti',
    'kurtii' => 'Kurti',
    'kurtis' => 'Kurti',
    'kurta' => 'Kurta',
    'kurtaa' => 'Kurta',
    'anarkali' => 'Anarkali',
    'anarkly' => 'Anarkali',
    'anarkaly' => 'Anarkali',
    'lehenga' => 'Lehenga',
    'lehnga' => 'Lehenga',
    'lahenga' => 'Lehenga',
    'choli' => 'Choli',
    'choly' => 'Choli',
    'saree' => 'Saree',
    'sari' => 'Saree',
    'sare' => 'Saree',
    'dupatta' => 'Dupatta',
    'dupata' => 'Dupatta',
    'duppatta' => 'Dupatta',
    'sherwani' => 'Sherwani',
    'shervani' => 'Sherwani',
    'sharwani' => 'Sherwani',
    'bandhgala' => 'Bandhgala',
    'jodhpuri' => 'Jodhpuri',
    'salwar' => 'Salwar',
    'shalwar' => 'Salwar',
    'palazzo' => 'Palazzo',
    'plazzo' => 'Palazzo',
    'gharara' => 'Gharara',
    'sharara' => 'Sharara',
    'dhoti' => 'Dhoti',

    // Dresses & Bottoms
    'dres' => 'Dress',
    'drese' => 'Dress',
    'dress' => 'Dress',
    'gwon' => 'Gown',
    'gowan' => 'Gown',
    'gown' => 'Gown',
    'frok' => 'Frock',
    'frock' => 'Frock',
    'pant' => 'Pants',
    'pnt' => 'Pants',
    'pants' => 'Pants',
    'trouser' => 'Trousers',
    'trousers' => 'Trousers',
    'trouzer' => 'Trousers',
    'trouzrs' => 'Trousers',
    'jean' => 'Jeans',
    'jeens' => 'Jeans',
    'jens' => 'Jeans',
    'jeans' => 'Jeans',
    'skirt' => 'Skirt',
    'skrt' => 'Skirt',
    'kavachi' => 'Kavachi',
    'top' => 'Top',
    'crop' => 'Crop',
    'hoodie' => 'Hoodie',
    'hodi' => 'Hoodie',
    'sweater' => 'Sweater',
    'sweter' => 'Sweater',

    // Fabrics & Materials
    'slk' => 'Silk',
    'silkk' => 'Silk',
    'silk' => 'Silk',
    'coton' => 'Cotton',
    'cotten' => 'Cotton',
    'cotton' => 'Cotton',
    'linn' => 'Linen',
    'linan' => 'Linen',
    'linen' => 'Linen',
    'velvet' => 'Velvet',
    'velvet' => 'Velvet',
    'vlvet' => 'Velvet',
    'chiffon' => 'Chiffon',
    'chifon' => 'Chiffon',
    'georgette' => 'Georgette',
    'jorjet' => 'Georgette',
    'georget' => 'Georgette',
    'organza' => 'Organza',
    'satin' => 'Satin',
    'setin' => 'Satin',
    'denim' => 'Denim',
    'denm' => 'Denim',
    'wool' => 'Wool',
    'cashmere' => 'Cashmere',
    'khadi' => 'Khadi',
    'brocade' => 'Brocade',
    'jacquard' => 'Jacquard',

    // Colors
    'rd' => 'Red',
    'red' => 'Red',
    'blu' => 'Blue',
    'blue' => 'Blue',
    'bleu' => 'Blue',
    'blck' => 'Black',
    'blak' => 'Black',
    'black' => 'Black',
    'wht' => 'White',
    'white' => 'White',
    'whit' => 'White',
    'grn' => 'Green',
    'gren' => 'Green',
    'green' => 'Green',
    'yelow' => 'Yellow',
    'yellow' => 'Yellow',
    'yelo' => 'Yellow',
    'gld' => 'Gold',
    'gold' => 'Gold',
    'golden' => 'Golden',
    'slvr' => 'Silver',
    'silver' => 'Silver',
    'silvr' => 'Silver',
    'pnk' => 'Pink',
    'pink' => 'Pink',
    'prple' => 'Purple',
    'purple' => 'Purple',
    'orng' => 'Orange',
    'orange' => 'Orange',
    'mroon' => 'Maroon',
    'maroon' => 'Maroon',
    'nvy' => 'Navy',
    'navy' => 'Navy',
    'gry' => 'Grey',
    'gray' => 'Grey',
    'grey' => 'Grey',
    'brwn' => 'Brown',
    'brown' => 'Brown',
    'bige' => 'Beige',
    'beige' => 'Beige',

    // Styles & Attributes
    'emroidered' => 'Embroidered',
    'embroiderd' => 'Embroidered',
    'embroided' => 'Embroidered',
    'embroidery' => 'Embroidered',
    'royl' => 'Royal',
    'royal' => 'Royal',
    'royle' => 'Royal',
    'clasic' => 'Classic',
    'clasik' => 'Classic',
    'classic' => 'Classic',
    'prnt' => 'Printed',
    'prnted' => 'Printed',
    'printed' => 'Printed',
    'festiv' => 'Festive',
    'festive' => 'Festive',
    'designr' => 'Designer',
    'disigner' => 'Designer',
    'designer' => 'Designer',
    'handcrfted' => 'Handcrafted',
    'handcrafted' => 'Handcrafted',
    'premum' => 'Premium',
    'premium' => 'Premium',
    'casual' => 'Casual',
    'casul' => 'Casual',
    'formal' => 'Formal',
    'frml' => 'Formal',
    'party' => 'Party',
    'ethnc' => 'Ethnic',
    'ethnic' => 'Ethnic'
];

// Helper: Levenshtein distance check for unknown typos
function findClosestWord($word, $dictionary) {
    $lower = strtolower($word);
    
    // Exact dictionary match
    if (isset($dictionary[$lower])) {
        return $dictionary[$lower];
    }

    // Fuzzy check (distance threshold 1 or 2 depending on word length)
    $bestMatch = null;
    $shortest = -1;

    foreach ($dictionary as $wrong => $correct) {
        $lev = levenshtein($lower, $wrong);
        if ($lev === 0) {
            return $correct;
        }
        
        $maxAllowed = (strlen($wrong) <= 4) ? 1 : 2;
        if ($lev <= $maxAllowed) {
            if ($lev < $shortest || $shortest < 0) {
                $shortest = $lev;
                $bestMatch = $correct;
            }
        }
    }

    if ($bestMatch !== null) {
        return $bestMatch;
    }

    // Default: Return as capitalized title word
    return ucfirst($lower);
}

// Tokenize user input preserving punctuation/spaces
$tokens = preg_split('/(\s+)/', $query, -1, PREG_SPLIT_DELIM_CAPTURE);
$correctedTokens = [];
$hasCorrection = false;

foreach ($tokens as $token) {
    if (trim($token) === '') {
        $correctedTokens[] = $token;
        continue;
    }

    // Strip leading/trailing punctuation for lookup
    preg_match('/^([^a-zA-Z0-9]*)(.*?)([^a-zA-Z0-9]*)$/', $token, $m);
    $prefix = $m[1] ?? '';
    $word = $m[2] ?? '';
    $suffix = $m[3] ?? '';

    if (empty($word)) {
        $correctedTokens[] = $token;
        continue;
    }

    $correctedWord = findClosestWord($word, $dictionary);
    if (strcasecmp($word, $correctedWord) !== 0) {
        $hasCorrection = true;
    }

    $correctedTokens[] = $prefix . $correctedWord . $suffix;
}

$correctedName = implode('', $correctedTokens);

echo json_encode([
    'success' => true,
    'has_correction' => $hasCorrection,
    'original' => $query,
    'corrected' => $correctedName
]);

