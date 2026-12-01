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

require_once dirname(__DIR__) . '/app/Repositories/ContentRepository.php';
require_once dirname(__DIR__) . '/app/Services/ContentManagementService.php';
require_once dirname(__DIR__) . '/app/Services/PublicContentService.php';
require_once dirname(__DIR__) . '/app/Services/ActivityLogService.php';

require_once dirname(__DIR__) . '/app/Repositories/ClientRequestRepository.php';
require_once dirname(__DIR__) . '/app/Services/ClientRequestService.php';
require_once dirname(__DIR__) . '/app/Services/ContactService.php';

require_once dirname(__DIR__) . '/app/Repositories/ProjectTaskRepository.php';
require_once dirname(__DIR__) . '/app/Services/ProjectTaskService.php';

require_once dirname(__DIR__) . '/app/Repositories/MessagingRepository.php';
require_once dirname(__DIR__) . '/app/Services/MessagingService.php';

require_once dirname(__DIR__) . '/app/Repositories/MessagingRepository.php';
require_once dirname(__DIR__) . '/app/Services/MessagingService.php';
