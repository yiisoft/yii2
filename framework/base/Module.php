<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yii\base;

use ReflectionClass;
use Yii;
use yii\di\ServiceLocator;

use function is_array;

/**
 * Module is the base class for module and application classes.
 *
 * A module represents a sub-application which contains MVC elements by itself, such as models, views, controllers, etc.
 *
 * A module may consist of [[modules|sub-modules]].
 *
 * [[components|Components]] may be registered with the module so that they are globally accessible within the module.
 *
 * For more details and usage information on Module, see the [guide article on modules](guide:structure-modules).
 *
 * @property-write array $aliases List of path aliases to be defined. The array keys are alias names (must start with
 * `@`) and the array values are the corresponding paths or aliases. For example,
 * ```
 * [
 *     '@models' => '@app/models', // an existing alias
 *     '@backend' => __DIR__ . '/../backend',  // a directory
 * ]
 * ```
 * @property string $basePath The root directory of the module.
 * @property string $controllerPath The directory that contains the controller classes.
 * @property string $layoutPath The root directory of layout files. Defaults to "[[viewPath]]/layouts".
 * @property array $modules The modules (indexed by their IDs).
 * @property-read string $uniqueId The unique ID of the module.
 * @property-read string $version The version of this module.
 * @property-write string|callable|null $version The version of this module. Version can be specified as a PHP
 * callback, which can accept module instance as an argument and should return the actual version. For example:
 * ```
 * function (Module $module) {
 *     //return string
 * }
 * ```
 * @property string $viewPath The root directory of view files. Defaults to "[[basePath]]/views".
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @since 2.0
 */
class Module extends ServiceLocator
{
    /**
     * @event ActionEvent an event raised before executing a controller action.
     * You may set [[ActionEvent::isValid]] to be `false` to cancel the action execution.
     */
    public const EVENT_BEFORE_ACTION = 'beforeAction';
    /**
     * @event ActionEvent an event raised after executing a controller action.
     */
    public const EVENT_AFTER_ACTION = 'afterAction';
    /**
     * @var array custom module parameters (name => value).
     */
    public $params = [];
    /**
     * @var string an ID that uniquely identifies this module among other modules which have the same [[module|parent]].
     */
    public $id;
    /**
     * @var Module|null the parent module of this module. `null` if this module does not have a parent.
     */
    public $module;
    /**
     * @var string|bool|null the layout that should be applied for views within this module. This refers to a view name
     * relative to [[layoutPath]]. If this is not set, it means the layout value of the [[module|parent module]]
     * will be taken. If this is `false`, layout will be disabled within this module.
     */
    public $layout;
    /**
     * @var array mapping from controller ID to controller configurations.
     * Each name-value pair specifies the configuration of a single controller.
     * A controller configuration can be either a string or an array.
     * If the former, the string should be the fully qualified class name of the controller.
     * If the latter, the array must contain a `class` element which specifies
     * the controller's fully qualified class name, and the rest of the name-value pairs
     * in the array are used to initialize the corresponding controller properties. For example,
     *
     * ```
     * [
     *   'account' => 'app\controllers\UserController',
     *   'article' => [
     *      'class' => 'app\controllers\PostController',
     *      'pageTitle' => 'something new',
     *   ],
     * ]
     * ```
     */
    public $controllerMap = [];
    /**
     * @var array<string, class-string|array<string, mixed>> mapping from action IDs to standalone {@see Action} class
     * configurations. Mapped actions are dispatched by {@see runAction()} without requiring a hosting controller, in
     * parallel to {@see $controllerMap}.
     *
     * Each entry maps a route relative to this module, without leading or trailing slashes, to either a fully qualified
     * class name or an array configuration accepted by {@see \Yii::createObject()}. The class must extend
     * {@see Action}. The key becomes the action's {@see Action::$id}.
     *
     * Usage example:
     *
     * ```php
     * [
     *     'webhooks-stripe' => app\actions\StripeWebhookAction::class,
     *     'health'          => ['class' => app\actions\HealthCheckAction::class],
     * ]
     * ```
     *
     * A key takes precedence over {@see $controllerMap} and over module/controller resolution for the exact route only.
     *
     * Routes that do not equal a key fall through to the legacy controller pipeline unchanged, including longer routes
     * that start with a key (for example `health/status` with a `health` key), so a sub-module or controller with the
     * same first segment still handles them.
     *
     * Resolution scope: this map is consulted only by the module whose {@see runAction()} handles the route (typically
     * the application). Unlike {@see $controllerMap}, it is NOT resolved recursively across sub-modules during
     * nested-route dispatch. To expose a standalone action under a sub-module, set the sub-module's
     * {@see $actionNamespace} (which IS resolved recursively), or register the action in the dispatching module's
     * {@see $actionMap}.
     *
     * @since 22.0
     */
    public array $actionMap = [];
    /**
     * @var string|null the namespace that controller classes are in.
     * This namespace will be used to load controller classes by prepending it to the controller
     * class name.
     *
     * If not set, it will use the `controllers` sub-namespace under the namespace of this module.
     * For example, if the namespace of this module is `foo\bar`, then the default
     * controller namespace would be `foo\bar\controllers`.
     *
     * See also the [guide section on autoloading](guide:concept-autoloading) to learn more about
     * defining namespaces and how classes are loaded.
     */
    public $controllerNamespace;
    /**
     * The namespace where standalone {@see Action} subclasses are located for convention-based discovery, parallel to
     * {@see $controllerNamespace} for controllers.
     *
     * Discovery is opt-in: when this property is `null` (the default) or an empty string, the module resolves no route
     * to a standalone action by convention, on applications and sub-modules alike, and a sub-module does not inherit
     * the setting of its parent. Set it to the value of {@see $controllerNamespace} to keep standalone actions next to
     * controllers, or to a different namespace to organize them in their own folder (for example, vertical slices
     * under `app\UseCase`):
     *
     * Usage example:
     *
     * ```php
     * 'actionNamespace' => 'app\\UseCase',
     * ```
     *
     * With the example above, route `posts/index` resolves to `app\UseCase\posts\IndexAction`, route
     * `posts/view-summary` resolves to `app\UseCase\posts\ViewSummaryAction`, and so on. The same hyphen, slash, and
     * CamelCase rules apply as for controllers (see {@see createControllerByID()}). Only the exact spelling of the
     * class name resolves. The discovered action's {@see Action::$id} is the last route segment (`view-summary`), and
     * {@see Action::getUniqueId()} returns the full route.
     *
     * Resolution order in {@see runAction()}: explicit {@see $controllerMap}/{@see $actionMap} entries are checked
     * first, then sub-modules, then controllers by namespace, and finally standalone actions by namespace. When a
     * controller method AND a standalone Action class both match the same route, {@see runAction()} throws
     * {@see InvalidConfigException} so the developer disambiguates instead of silently shadowing one or the other.
     *
     * @since 22.0
     */
    public string|null $actionNamespace = null;
    /**
     * @var string the default route of this module. Defaults to `default`.
     * The route may consist of child module ID, controller ID, and/or action ID.
     * For example, `help`, `post/create`, `admin/post/create`.
     * If action ID is not given, it will take the default value as specified in
     * [[Controller::defaultAction]].
     */
    public $defaultRoute = 'default';

    /**
     * @var string the root directory of the module.
     */
    private $_basePath;
    /**
     * @var string The root directory that contains the controller classes for this module.
     */
    private $_controllerPath;
    /**
     * @var string the root directory that contains view files for this module
     */
    private $_viewPath;
    /**
     * @var string the root directory that contains layout view files for this module.
     */
    private $_layoutPath;
    /**
     * @var array child modules of this module
     */
    private $_modules = [];
    /**
     * @var string|callable|null the version of this module.
     * Version can be specified as a PHP callback, which can accept module instance as an argument and should
     * return the actual version. For example:
     *
     * ```
     * function (Module $module) {
     *     //return string|int
     * }
     * ```
     *
     * If not set, [[defaultVersion()]] will be used to determine actual value.
     *
     * @since 2.0.11
     */
    private $_version;

    /**
     * Constructor.
     * @param string $id the ID of this module.
     * @param Module|null $parent the parent module (if any).
     * @param array<string, mixed> $config name-value pairs that will be used to initialize the object properties.
     */
    public function __construct($id, $parent = null, $config = [])
    {
        $this->id = $id;
        $this->module = $parent;
        parent::__construct($config);
    }

    /**
     * Returns the currently requested instance of this module class.
     * If the module class is not currently requested, `null` will be returned.
     * This method is provided so that you access the module instance from anywhere within the module.
     * @return static|null the currently requested instance of this module class, or `null` if the module class is not requested.
     */
    public static function getInstance()
    {
        $class = get_called_class();
        return isset(Yii::$app->loadedModules[$class]) ? Yii::$app->loadedModules[$class] : null;
    }

    /**
     * Sets the currently requested instance of this module class.
     * @param Module|null $instance the currently requested instance of this module class.
     * If it is `null`, the instance of the calling class will be removed, if any.
     */
    public static function setInstance($instance)
    {
        if ($instance === null) {
            unset(Yii::$app->loadedModules[get_called_class()]);
        } else {
            Yii::$app->loadedModules[get_class($instance)] = $instance;
        }
    }

    /**
     * Initializes the module.
     *
     * This method is called after the module is created and initialized with property values given in configuration.
     *
     * The default implementation will initialize [[controllerNamespace]] if it is not set.
     *
     * If you override this method, please make sure you call the parent implementation.
     */
    public function init()
    {
        if ($this->controllerNamespace === null) {
            $class = get_class($this);

            if (($pos = strrpos($class, '\\')) !== false) {
                $this->controllerNamespace = substr($class, 0, $pos) . '\\controllers';
            }
        }
    }

    /**
     * Returns an ID that uniquely identifies this module among all modules within the current application.
     * Note that if the module is an application, an empty string will be returned.
     * @return string the unique ID of the module.
     */
    public function getUniqueId()
    {
        return $this->module ? ltrim($this->module->getUniqueId() . '/' . $this->id, '/') : $this->id;
    }

    /**
     * Returns the root directory of the module.
     * It defaults to the directory containing the module class file.
     * @return string the root directory of the module.
     */
    public function getBasePath()
    {
        if ($this->_basePath === null) {
            $class = new \ReflectionClass($this);
            $this->_basePath = dirname($class->getFileName());
        }

        return $this->_basePath;
    }

    /**
     * Sets the root directory of the module.
     * This method can only be invoked at the beginning of the constructor.
     * @param string $path the root directory of the module. This can be either a directory name or a [path alias](guide:concept-aliases).
     * @throws InvalidArgumentException if the directory does not exist.
     */
    public function setBasePath($path)
    {
        $path = Yii::getAlias($path);
        $p = strncmp($path, 'phar://', 7) === 0 ? $path : realpath($path);
        if (is_string($p) && is_dir($p)) {
            $this->_basePath = $p;
        } else {
            throw new InvalidArgumentException("The directory does not exist: $path");
        }
    }

    /**
     * Returns the directory that contains the controller classes according to [[controllerNamespace]].
     * Note that in order for this method to return a value, you must define
     * an alias for the root namespace of [[controllerNamespace]].
     * @return string the directory that contains the controller classes.
     * @throws InvalidArgumentException if there is no alias defined for the root namespace of [[controllerNamespace]].
     */
    public function getControllerPath()
    {
        if ($this->_controllerPath === null) {
            $this->_controllerPath = Yii::getAlias('@' . str_replace('\\', '/', $this->controllerNamespace));
        }

        return $this->_controllerPath;
    }

    /**
     * Sets the directory that contains the controller classes.
     * @param string $path the root directory that contains the controller classes.
     * @throws InvalidArgumentException if the directory is invalid.
     * @since 2.0.44
     */
    public function setControllerPath($path)
    {
        $this->_controllerPath = Yii::getAlias($path);
    }

    /**
     * Returns the directory that contains the view files for this module.
     * @return string the root directory of view files. Defaults to "[[basePath]]/views".
     */
    public function getViewPath()
    {
        if ($this->_viewPath === null) {
            $this->_viewPath = $this->getBasePath() . DIRECTORY_SEPARATOR . 'views';
        }

        return $this->_viewPath;
    }

    /**
     * Sets the directory that contains the view files.
     * @param string $path the root directory of view files.
     * @throws InvalidArgumentException if the directory is invalid.
     */
    public function setViewPath($path)
    {
        $this->_viewPath = Yii::getAlias($path);
    }

    /**
     * Returns the directory that contains layout view files for this module.
     * @return string the root directory of layout files. Defaults to "[[viewPath]]/layouts".
     */
    public function getLayoutPath()
    {
        if ($this->_layoutPath === null) {
            $this->_layoutPath = $this->getViewPath() . DIRECTORY_SEPARATOR . 'layouts';
        }

        return $this->_layoutPath;
    }

    /**
     * Sets the directory that contains the layout files.
     * @param string $path the root directory or [path alias](guide:concept-aliases) of layout files.
     * @throws InvalidArgumentException if the directory is invalid
     */
    public function setLayoutPath($path)
    {
        $this->_layoutPath = Yii::getAlias($path);
    }

    /**
     * Returns current module version.
     * If version is not explicitly set, [[defaultVersion()]] method will be used to determine its value.
     * @return string the version of this module.
     * @since 2.0.11
     */
    public function getVersion()
    {
        if ($this->_version === null) {
            $this->_version = $this->defaultVersion();
        } else {
            if (!is_scalar($this->_version)) {
                $this->_version = call_user_func($this->_version, $this);
            }
        }

        return $this->_version;
    }

    /**
     * Sets current module version.
     * @param string|callable|null $version the version of this module.
     * Version can be specified as a PHP callback, which can accept module instance as an argument and should
     * return the actual version. For example:
     *
     * ```
     * function (Module $module) {
     *     //return string
     * }
     * ```
     *
     * @since 2.0.11
     */
    public function setVersion($version)
    {
        $this->_version = $version;
    }

    /**
     * Returns default module version.
     * Child class may override this method to provide more specific version detection.
     * @return string the version of this module.
     * @since 2.0.11
     */
    protected function defaultVersion()
    {
        if ($this->module === null) {
            return '1.0';
        }

        return $this->module->getVersion();
    }

    /**
     * Defines path aliases.
     * This method calls [[Yii::setAlias()]] to register the path aliases.
     * This method is provided so that you can define path aliases when configuring a module.
     * @param array $aliases list of path aliases to be defined. The array keys are alias names
     * (must start with `@`) and the array values are the corresponding paths or aliases.
     * For example,
     *
     * ```
     * [
     *     '@models' => '@app/models', // an existing alias
     *     '@backend' => __DIR__ . '/../backend',  // a directory
     * ]
     * ```
     */
    public function setAliases($aliases)
    {
        foreach ($aliases as $name => $alias) {
            Yii::setAlias($name, $alias);
        }
    }

    /**
     * Checks whether the child module of the specified ID exists.
     * This method supports checking the existence of both child and grand child modules.
     * @param string $id module ID. For grand child modules, use ID path relative to this module (e.g. `admin/content`).
     * @return bool whether the named module exists. Both loaded and unloaded modules
     * are considered.
     */
    public function hasModule($id)
    {
        if (($pos = strpos($id, '/')) !== false) {
            // sub-module
            $module = $this->getModule(substr($id, 0, $pos));

            return $module === null ? false : $module->hasModule(substr($id, $pos + 1));
        }

        return isset($this->_modules[$id]);
    }

    /**
     * Retrieves the child module of the specified ID.
     * This method supports retrieving both child modules and grand child modules.
     * @param string $id module ID (case-sensitive). To retrieve grand child modules,
     * use ID path relative to this module (e.g. `admin/content`).
     * @param bool $load whether to load the module if it is not yet loaded.
     * @return Module|null the module instance, `null` if the module does not exist.
     * @see hasModule()
     */
    public function getModule($id, $load = true)
    {
        if (($pos = strpos($id, '/')) !== false) {
            // sub-module
            $module = $this->getModule(substr($id, 0, $pos));

            return $module === null ? null : $module->getModule(substr($id, $pos + 1), $load);
        }

        if (isset($this->_modules[$id])) {
            if ($this->_modules[$id] instanceof self) {
                return $this->_modules[$id];
            } elseif ($load) {
                Yii::debug("Loading module: $id", __METHOD__);
                /** @var self $module */
                $module = Yii::createObject($this->_modules[$id], [$id, $this]);
                $module::setInstance($module);
                return $this->_modules[$id] = $module;
            }
        }

        return null;
    }

    /**
     * Adds a sub-module to this module.
     * @param string $id module ID.
     * @param Module|array|null $module the sub-module to be added to this module. This can
     * be one of the following:
     *
     * - a [[Module]] object
     * - a configuration array: when [[getModule()]] is called initially, the array
     *   will be used to instantiate the sub-module
     * - `null`: the named sub-module will be removed from this module
     */
    public function setModule($id, $module)
    {
        if ($module === null) {
            unset($this->_modules[$id]);
        } else {
            $this->_modules[$id] = $module;
            if ($module instanceof self) {
                $module->module = $this;
            }
        }
    }

    /**
     * Returns the sub-modules in this module.
     * @param bool $loadedOnly whether to return the loaded sub-modules only. If this is set `false`,
     * then all sub-modules registered in this module will be returned, whether they are loaded or not.
     * Loaded modules will be returned as objects, while unloaded modules as configuration arrays.
     * @return array the modules (indexed by their IDs).
     */
    public function getModules($loadedOnly = false)
    {
        if ($loadedOnly) {
            $modules = [];
            foreach ($this->_modules as $module) {
                if ($module instanceof self) {
                    $modules[] = $module;
                }
            }

            return $modules;
        }

        return $this->_modules;
    }

    /**
     * Registers sub-modules in the current module.
     *
     * Each sub-module should be specified as a name-value pair, where
     * name refers to the ID of the module and value the module or a configuration
     * array that can be used to create the module. In the latter case, [[Yii::createObject()]]
     * will be used to create the module.
     *
     * If a new sub-module has the same ID as an existing one, the existing one will be overwritten silently.
     *
     * The following is an example for registering two sub-modules:
     *
     * ```
     * [
     *     'comment' => [
     *         'class' => 'app\modules\comment\CommentModule',
     *         'db' => 'db',
     *     ],
     *     'booking' => ['class' => 'app\modules\booking\BookingModule'],
     * ]
     * ```
     *
     * @param array $modules modules (id => module configuration or instances).
     */
    public function setModules($modules)
    {
        foreach ($modules as $id => $module) {
            $this->_modules[$id] = $module;
            if ($module instanceof self) {
                $module->module = $this;
            }
        }
    }

    /**
     * Runs a controller action specified by a route.
     *
     * This method parses the specified route and creates the corresponding child module(s), controller and action
     * instances. It then calls [[Controller::runAction()]] to run the action with the given parameters.
     *
     * If the route is empty, the method will use [[defaultRoute]].
     *
     * Since version 22.0, when the route, trimmed of leading and trailing slashes, equals a key in [[actionMap]], the
     * action is dispatched as a standalone action via [[runMappedAction()]], without resolving a controller. When no
     * controller resolves the route either, the method falls back to convention-based standalone action lookup under
     * [[actionNamespace]] via [[createStandaloneAction()]]; the resulting action runs through the lifecycle of the
     * module that owns it and of every ancestor of that module. When a controller method AND a standalone Action class
     * both match the same route, the method throws [[InvalidConfigException]] so the developer disambiguates instead
     * of silently shadowing one or the other.
     *
     * @param string $route The route that specifies the action.
     * @param array $params The parameters to be passed to the action.
     *
     * @throws InvalidConfigException if a controller method and a standalone Action class both match the same route.
     * @throws InvalidRouteException if the requested route cannot be resolved into an action successfully.
     *
     * @return mixed The result of the action.
     */
    public function runAction($route, $params = [])
    {
        $normalizedRoute = trim((string) $route, '/');

        if ($normalizedRoute !== '' && isset($this->actionMap[$normalizedRoute])) {
            return $this->runMappedAction($normalizedRoute, $params);
        }

        $parts = $this->createController($route);

        $controller = null;
        $actionID = null;

        if (is_array($parts)) {
            [$controller, $actionID] = $parts;
            $resolvedActionID = $actionID === '' ? $controller->defaultAction : $actionID;

            if ($controller->createAction($resolvedActionID) !== null) {
                if ($this->createStandaloneAction($route) !== null) {
                    $id = $this->getUniqueId();

                    throw new InvalidConfigException(
                        'Route "'
                        . ($id === '' ? $route : "{$id}/{$route}")
                        . '" matches both a controller action and a standalone Action class. '
                        . 'Remove one to disambiguate.',
                    );
                }

                $oldController = Yii::$app->controller;
                Yii::$app->controller = $controller;

                $result = $controller->runAction($actionID, $params);

                if ($oldController !== null) {
                    Yii::$app->controller = $oldController;
                }

                return $result;
            }
        }

        $action = $this->createStandaloneAction($route);

        if ($action !== null) {
            return $this->runStandaloneAction($action, $params);
        }

        if ($controller !== null) {
            throw new InvalidRouteException(
                'Unable to resolve the request: ' . $controller->getUniqueId() . '/' . $actionID
            );
        }

        $id = $this->getUniqueId();

        throw new InvalidRouteException(
            'Unable to resolve the request "' . ($id === '' ? $route : "{$id}/{$route}") . '".',
        );
    }

    /**
     * Runs a standalone action registered in [[actionMap]].
     *
     * The action is instantiated via [[\Yii::createObject()]] with no positional constructor arguments, allowing the
     * DI container to autowire typed dependencies declared on the action's constructor. The dispatcher assigns
     * [[Action::$id]] after construction and then delegates lifecycle to [[runStandaloneAction()]].
     *
     * @param string $id The action ID present in [[actionMap]].
     * @param array $params The parameters to be matched against the action's `run()` signature.
     *
     * @return mixed the action result, or `null` if execution was canceled by a before-action listener.
     *
     * @since 22.0
     */
    protected function runMappedAction(string $id, array $params): mixed
    {
        /** @var Action $action */
        $action = Yii::createObject($this->actionMap[$id]);

        $action->id = $id;

        $action->setModule($this);

        return $this->runStandaloneAction($action, $params);
    }

    /**
     * Resolves a route to a standalone {@see Action} class through convention-based discovery under
     * [[actionNamespace]].
     *
     * Recurses through registered sub-modules using their first-segment ID, matching the pattern of
     * {@see createController()}. When the route does not match a sub-module, the last segment is converted to a
     * CamelCased class name with an `Action` suffix, the preceding segments form a sub-namespace prefix, and the result
     * is looked up under the owning module's [[actionNamespace]].
     *
     * The resolved class must be declared with exactly the computed name, so case and hyphen variants of a route do not
     * resolve, must extend [[Action]], must NOT extend [[Controller]], and must be instantiable (not abstract, no
     * private constructor); otherwise this method returns `null` and the caller falls through to the controller
     * pipeline (or to `InvalidRouteException`).
     *
     * The returned action is owned by the module that resolved it. Its [[Action::$id]] is the last route segment, and
     * [[Action::getUniqueId()]] returns the full route including the owning module's unique ID.
     *
     * @param string $route The route relative to this module.
     *
     * @return Action|null A resolved standalone action ready for dispatch, or `null` when no class matches.
     *
     * @since 22.0
     */
    protected function createStandaloneAction(string $route): Action|null
    {
        if ($route === '') {
            $route = $this->defaultRoute;
        }

        $route = trim($route, '/');

        if ($route === '' || strpos($route, '//') !== false) {
            return null;
        }

        $firstSlash = strpos($route, '/');
        $firstSegment = $firstSlash === false ? $route : substr($route, 0, $firstSlash);

        $module = $this->getModule($firstSegment);

        if ($module !== null) {
            $remainder = $firstSlash === false ? '' : substr($route, $firstSlash + 1);

            return $module->createStandaloneAction($remainder);
        }

        if ($this->actionNamespace === null || $this->actionNamespace === '') {
            return null;
        }

        $lastSlash = strrpos($route, '/');

        if ($lastSlash === false) {
            $prefix = '';
            $idPart = $route;
        } else {
            $prefix = substr($route, 0, $lastSlash + 1);
            $idPart = substr($route, $lastSlash + 1);
        }

        if ($idPart === '' || $this->isIncorrectClassNameOrPrefix($idPart, $prefix)) {
            return null;
        }

        $className = preg_replace_callback(
            '%-([a-z0-9_])%i',
            fn ($matches): string => ucfirst($matches[1]),
            ucfirst($idPart),
        ) . 'Action';
        $className = ltrim(
            "{$this->actionNamespace}\\" . str_replace('/', '\\', $prefix) . $className,
            '\\',
        );

        if (strpos($className, '-') !== false || !class_exists($className)) {
            return null;
        }

        $reflection = new ReflectionClass($className);

        if ($reflection->getName() !== $className) {
            return null;
        }

        if (!is_subclass_of($className, Action::class) || is_subclass_of($className, Controller::class)) {
            return null;
        }

        if (!$reflection->isInstantiable()) {
            return null;
        }

        /** @var Action $action */
        $action = Yii::createObject($className);

        $action->id = $idPart;

        $action->setRoutePrefix(rtrim($prefix, '/'));
        $action->setModule($this);

        return $action;
    }

    /**
     * Runs a standalone {@see Action} instance through the standard module/action event lifecycle.
     *
     * The module chain starts at the module that owns the action ({@see Action::getModule()}, or this module when the
     * action has none) and includes every ancestor up to the application. The chain fires [[EVENT_BEFORE_ACTION]]
     * outer-to-inner before execution and [[EVENT_AFTER_ACTION]] inner-to-outer afterwards, mirroring
     * [[Controller::runAction()]]. The action itself also fires
     * [[Controller::EVENT_BEFORE_ACTION]] and [[Controller::EVENT_AFTER_ACTION]] so behaviors attached via the action's
     * [[behaviors()]] (for example [[\yii\filters\AccessControl]] or [[\yii\filters\VerbFilter]]) participate in the
     * lifecycle.
     *
     * Setting [[ActionEvent::isValid]] to `false` in any before-action listener cancels the action and returns `null`.
     *
     * @param Action $action The action to run.
     * @param array $params The parameters to be matched against the action's `run()` signature.
     *
     * @return mixed The action result, or `null` if execution was canceled by a before-action listener.
     *
     * @since 22.0
     */
    protected function runStandaloneAction(Action $action, array $params): mixed
    {
        if (Yii::$app->requestedAction === null) {
            Yii::$app->requestedAction = $action;
        }

        $owner = $action->getModule() ?? $this;

        $modulesOuterToInner = [$owner];
        $ancestor = $owner->module;

        while ($ancestor !== null) {
            array_unshift($modulesOuterToInner, $ancestor);

            $ancestor = $ancestor->module;
        }

        $modulesInnerToOuter = [];
        $runAction = true;

        foreach ($modulesOuterToInner as $module) {
            if ($module->beforeAction($action)) {
                array_unshift($modulesInnerToOuter, $module);
            } else {
                $runAction = false;

                break;
            }
        }

        if ($runAction) {
            $beforeEvent = new ActionEvent($action);
            $action->trigger(Controller::EVENT_BEFORE_ACTION, $beforeEvent);

            if (!$beforeEvent->isValid) {
                $runAction = false;
            }
        }

        $result = null;

        if ($runAction) {
            $result = $action->runWithParams($params);

            $afterEvent = new ActionEvent($action);

            $afterEvent->result = $result;

            $action->trigger(Controller::EVENT_AFTER_ACTION, $afterEvent);

            $result = $afterEvent->result;

            foreach ($modulesInnerToOuter as $module) {
                $result = $module->afterAction($action, $result);
            }
        }

        return $result;
    }

    /**
     * Creates a controller instance based on the given route.
     *
     * The route should be relative to this module. The method implements the following algorithm
     * to resolve the given route:
     *
     * 1. If the route is empty, use [[defaultRoute]];
     * 2. If the first segment of the route is found in [[controllerMap]], create a controller
     *    based on the corresponding configuration found in [[controllerMap]];
     * 3. If the first segment of the route is a valid module ID as declared in [[modules]],
     *    call the module's `createController()` with the rest part of the route;
     * 4. The given route is in the format of `abc/def/xyz`. Try either `abc\DefController`
     *    or `abc\def\XyzController` class within the [[controllerNamespace|controller namespace]].
     *
     * If any of the above steps resolves into a controller, it is returned together with the rest
     * part of the route which will be treated as the action ID. Otherwise, `false` will be returned.
     *
     * @param string $route the route consisting of module, controller and action IDs.
     * @return array{Controller<static>, string}|false If the controller is created successfully, it will be returned together
     * with the requested action ID. Otherwise `false` will be returned.
     * @throws InvalidConfigException if the controller class and its file do not match.
     *
     * @phpstan-return array{Controller<static>, string}|false
     * @psalm-return array{Controller<self>, string}|false
     */
    public function createController($route)
    {
        if ($route === '') {
            $route = $this->defaultRoute;
        }

        // double slashes or leading/ending slashes may cause substr problem
        $route = trim($route, '/');
        if (strpos($route, '//') !== false) {
            return false;
        }

        if (strpos($route, '/') !== false) {
            list($id, $route) = explode('/', $route, 2);
        } else {
            $id = $route;
            $route = '';
        }

        // module and controller map take precedence
        if (isset($this->controllerMap[$id])) {
            $controller = Yii::createObject($this->controllerMap[$id], [$id, $this]);
            return [$controller, $route];
        }
        $module = $this->getModule($id);
        if ($module !== null) {
            return $module->createController($route);
        }

        if (($pos = strrpos($route, '/')) !== false) {
            $id .= '/' . substr($route, 0, $pos);
            $route = substr($route, $pos + 1);
        }

        $controller = $this->createControllerByID($id);
        if ($controller === null && $route !== '') {
            $controller = $this->createControllerByID($id . '/' . $route);
            $route = '';
        }

        return $controller === null ? false : [$controller, $route];
    }

    /**
     * Creates a controller based on the given controller ID.
     *
     * The controller ID is relative to this module. The controller class
     * should be namespaced under [[controllerNamespace]].
     *
     * Note that this method does not check [[modules]] or [[controllerMap]].
     *
     * @param string $id the controller ID.
     * @return Controller<static>|null the newly created controller instance, or `null` if the controller ID is invalid.
     * @throws InvalidConfigException if the controller class and its file name do not match.
     * This exception is only thrown when in debug mode.
     *
     * @phpstan-return Controller<static>|null
     * @psalm-return Controller<self>|null
     */
    public function createControllerByID($id)
    {
        $pos = strrpos($id, '/');
        if ($pos === false) {
            $prefix = '';
            $className = $id;
        } else {
            $prefix = substr($id, 0, $pos + 1);
            $className = substr($id, $pos + 1);
        }

        if ($this->isIncorrectClassNameOrPrefix($className, $prefix)) {
            return null;
        }

        $className = preg_replace_callback('%-([a-z0-9_])%i', function ($matches) {
            return ucfirst($matches[1]);
        }, ucfirst($className)) . 'Controller';
        $className = ltrim($this->controllerNamespace . '\\' . str_replace('/', '\\', $prefix) . $className, '\\');
        if (strpos($className, '-') !== false || !class_exists($className)) {
            return null;
        }

        if (is_subclass_of($className, 'yii\base\Controller')) {
            $controller = Yii::createObject($className, [$id, $this]);
            return get_class($controller) === $className ? $controller : null;
        } elseif (YII_DEBUG) {
            throw new InvalidConfigException('Controller class must extend from \\yii\\base\\Controller.');
        }

        return null;
    }

    /**
     * Checks if class name or prefix is incorrect
     *
     * @param string $className
     * @param string $prefix
     * @return bool
     */
    private function isIncorrectClassNameOrPrefix($className, $prefix)
    {
        if (!preg_match('%^[a-z][a-z0-9_]*(?:-[a-z][a-z0-9_]*)*$%', $className)) {
            return true;
        }
        if ($prefix !== '' && !preg_match('%^[a-z0-9_/]+$%i', $prefix)) {
            return true;
        }

        return false;
    }

    /**
     * This method is invoked right before an action within this module is executed.
     *
     * The method will trigger the [[EVENT_BEFORE_ACTION]] event. The return value of the method
     * will determine whether the action should continue to run.
     *
     * In case the action should not run, the request should be handled inside of the `beforeAction` code
     * by either providing the necessary output or redirecting the request. Otherwise the response will be empty.
     *
     * If you override this method, your code should look like the following:
     *
     * ```
     * public function beforeAction($action)
     * {
     *     if (!parent::beforeAction($action)) {
     *         return false;
     *     }
     *
     *     // your custom code here
     *
     *     return true; // or false to not run the action
     * }
     * ```
     *
     * @param Action<Controller<static>> $action the action to be executed.
     * @return bool whether the action should continue to be executed.
     *
     * @phpstan-param Action<Controller<static>> $action
     * @psalm-param Action<Controller<self>> $action
     */
    public function beforeAction($action)
    {
        $event = new ActionEvent($action);
        $this->trigger(self::EVENT_BEFORE_ACTION, $event);
        return $event->isValid;
    }

    /**
     * This method is invoked right after an action within this module is executed.
     *
     * The method will trigger the [[EVENT_AFTER_ACTION]] event. The return value of the method
     * will be used as the action return value.
     *
     * If you override this method, your code should look like the following:
     *
     * ```
     * public function afterAction($action, $result)
     * {
     *     $result = parent::afterAction($action, $result);
     *     // your custom code here
     *     return $result;
     * }
     * ```
     *
     * @param Action<Controller<static>> $action the action just executed.
     * @param mixed $result the action return result.
     * @return mixed the processed action result.
     *
     * @phpstan-param Action<Controller<static>> $action
     * @psalm-param Action<Controller<self>> $action
     */
    public function afterAction($action, $result)
    {
        $event = new ActionEvent($action);
        $event->result = $result;
        $this->trigger(self::EVENT_AFTER_ACTION, $event);
        return $event->result;
    }

    /**
     * {@inheritdoc}
     *
     * Since version 2.0.13, if a component isn't defined in the module, it will be looked up in the parent module.
     * The parent module may be the application.
     */
    public function get($id, $throwException = true)
    {
        if (!isset($this->module)) {
            return parent::get($id, $throwException);
        }

        $component = parent::get($id, false);
        if ($component === null) {
            $component = $this->module->get($id, $throwException);
        }
        return $component;
    }

    /**
     * {@inheritdoc}
     *
     * Since version 2.0.13, if a component isn't defined in the module, it will be looked up in the parent module.
     * The parent module may be the application.
     */
    public function has($id, $checkInstance = false)
    {
        return parent::has($id, $checkInstance) || (isset($this->module) && $this->module->has($id, $checkInstance));
    }
}
