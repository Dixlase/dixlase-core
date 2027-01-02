/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
 * Website: https://exc-d.com
 *
 * Registers the shared `accordion` data for the setup wizard, where the
 * install hint component (components/install/hint.blade.php) folds its
 * explanation into an animated panel (x-collapse).
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, version 3 of the License.
 */

import Alpine from '@alpinejs/csp';
import { accordion } from '../../common/js/alpine-data/index.js';

Alpine.data('accordion', accordion);
