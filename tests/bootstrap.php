<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/Core/DatabaseConnection.php';
require_once dirname(__DIR__) . '/app/Core/DatabaseException.php';
require_once dirname(__DIR__) . '/app/Core/DatabaseManager.php';
require_once dirname(__DIR__) . '/app/Repositories/BaseRepository.php';

require_once dirname(__DIR__) . '/app/Services/PasswordPolicy.php';

require_once dirname(__DIR__) . '/app/Services/PermissionPolicy.php';

require_once dirname(__DIR__) . '/app/Repositories/RoleRepository.php';
require_once dirname(__DIR__) . '/app/Services/AuthorizationException.php';
require_once dirname(__DIR__) . '/app/Services/AuthorizationService.php';
