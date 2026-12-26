# Configuration

You may configure various options within `php-semver-checker` to make them more to your liking. In order to do so, you have to create a JSON or YAML file which will be passed to `php-semver-checker` using the `--config myconfig.json` or `-c myconfig.json` flag. PHP configuration files returning an array are also supported.

```json
{
	"level": {
		"mapping": {
			"V001": "PATCH"
		}
	}
}
```

## Configuration file

By default, `php-semver-checker` will search for a file called `php-semver-checker.yml` within the current directory. If one is found, it'll read its configuration from that file.

If no  `php-semver-checker.yml` file exists but a `php-semver-checker.yml.dist` file exists (for distribution purpose), configuration will be read from that file.

## Configuration sections

The following describes every section of the configuration in more details in order to allow you to customize `php-semver-checker` to your liking.

### Level

#### Mapping

Every item in the mapping section presents a rule that you may override. The key is the ruleset code and the value is the semantic version level you want the rule to generate when it is detected.

```json
{
	"level": {
		"mapping": {
			"V001": "PATCH",
			"V006": "MAJOR",
		}
	}
}
```

#### File mapping

File-specific level overrides can be defined under `level.file-mapping`. Each key is a regular expression matched against the file path reported for a change, and each value maps rule codes to levels. Patterns are evaluated in definition order; when multiple patterns match, later matching patterns override earlier ones for the codes they define.

```yaml
level:
  mapping:
    V006: MAJOR
  file-mapping:
    '#(^|/)Console/Commands/#':
      V006: MINOR
      V010: MINOR
```

File-specific overrides take precedence over the global `level.mapping` values.
