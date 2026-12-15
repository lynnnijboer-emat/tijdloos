<?php

/*
|--------------------------------------------------------------------------
| Magazine
|--------------------------------------------------------------------------
|
| The /magazine page embeds this PDF from the "public" disk
| (storage/app/public). The PDF is not in git: copy it there by hand. When
| the file is missing the page shows a "binnenkort" message instead.
|
*/

return [

    'disk' => 'public',

    'pdf_path' => 'magazine/tijdloos-thuis-magazine.pdf',

];
