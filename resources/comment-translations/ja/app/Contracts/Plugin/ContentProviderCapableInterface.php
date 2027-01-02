<?php

return [
    'Get the types of content to provide' => '提供するコンテンツの種類を取得',
    'Example: [\'page\', \'post\']' => '例: [\'page\', \'post\']',
    'Check if the specified content type is provided' => '指定したコンテンツタイプを提供しているか',
    'Deprecated: use ApiResourceProviderInterface to declare content types' => '非推奨：コンテンツの種類は ApiResourceProviderInterface で宣言する',
    'Nothing in core reads this interface. The content types on a site are' => 'コアにはこのインターフェースを読む箇所がない。サイトのコンテンツの種類は、',
    'listed by GET /api/v1/resources, built from ApiResourceProviderInterface,' => 'GET /api/v1/resources が ApiResourceProviderInterface から一覧にする。',
    'which carries a label, a source and filters as well as the type. Kept so' => 'そちらは種類に加えて表示名・提供元・絞り込みを持つ。今ある実装が',
    'existing implementations still load; it will be removed in a later minor.' => '読み込めるように残しているが、今後のマイナーで削除する。',
    'Implement ApiResourceProviderInterface instead.' => '代わりに ApiResourceProviderInterface を実装する。',

    // ----- metadata (underscore-prefixed; ignored as translation entries) -----
    '_review_status' => [
        'Get the types of content to provide' => 'machine',
        'Example: [\'page\', \'post\']' => 'machine',
        'Check if the specified content type is provided' => 'machine',
        'Deprecated: use ApiResourceProviderInterface to declare content types' => 'human',
        'Nothing in core reads this interface. The content types on a site are' => 'human',
        'listed by GET /api/v1/resources, built from ApiResourceProviderInterface,' => 'human',
        'which carries a label, a source and filters as well as the type. Kept so' => 'human',
        'existing implementations still load; it will be removed in a later minor.' => 'human',
        'Implement ApiResourceProviderInterface instead.' => 'human',
    ],
];
