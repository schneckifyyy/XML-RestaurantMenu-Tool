<?php

// Forward Symfony CLI requests from the workspace root to the real front controller
// in the Symfony app at XML-Tool/public/index.php.
// This file must RETURN the callable that Symfony's runtime expects.

return require __DIR__ . '/XML-Tool/public/index.php';


