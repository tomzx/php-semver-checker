**Note** In *italic* are the rules that are not implemented yet. Feel free to submit a PR if you implement any of them.

# Functions

Code | Level | Rule
-----|-------|-------
V001 | MAJOR | Function removed
V002 | MAJOR | Function parameter added
V003 | MINOR | Function added
V004 | PATCH | Function implementation changed
V067 | PATCH | Function parameter name changed
V068 | MAJOR | Function parameter removed
V069 | MAJOR | Function parameter typing added
V070 | MINOR | Function parameter typing removed
V071 | MINOR | Function parameter default added
V072 | MAJOR | Function parameter default removed
V073 | MINOR | Function parameter default value changed
V136 | MAJOR | Function return type added
V137 | MINOR | Function return type removed
V138 | MAJOR | Function return type changed
V160 | PATCH | Function name case changed
V218 | MAJOR | Function parameter by-ref added
V219 | MAJOR | Function parameter by-ref removed
V226 | MAJOR | Function parameter variadic added
V227 | MAJOR | Function parameter variadic removed

# Classes

Code | Level | Rule
-----|-------|-------
V005 | MAJOR | Class removed
V006 | MAJOR | Class public method removed
V007 | MAJOR | Class protected method removed
V008 | MAJOR | Class public property removed
V009 | MAJOR | Class protected property removed
V010 | MAJOR | Class public method parameter added
V011 | MAJOR | Class protected method parameter added
V012 | MAJOR | New public constructor (does not match supertype)
V013 | MAJOR | New protected constructor (does not match supertype)
V015 | MAJOR | Class public method added
V016 | MAJOR | Class protected method added
V019 | MAJOR | Class public property added
V020 | MAJOR | Class protected property added
V014 | MINOR | Class added
V017 | MINOR | Final class public method added
V018 | PATCH | Final class protected method added
V021 | MINOR | Final class protected method parameter added
V022 | PATCH | Final class protected method removed
V023 | PATCH | [Final] Class public class method implementation changed
V024 | PATCH | [Final] Class protected class method implementation changed
V025 | PATCH | [Final] Class private class method implementation changed
V026 | PATCH | Class private property added
V027 | PATCH | Class private property removed
V028 | PATCH | Class private method added
V029 | PATCH | Class private method removed
V030 | PATCH | Final class private method added
V031 | PATCH | Class private method parameter added
V060 | PATCH | Class public method parameter name changed
V061 | PATCH | Class protected method parameter name changed
V062 | PATCH | Class private method parameter name changed
V080 | MAJOR | Final class public method parameter added
V081 | MINOR | Final class private method parameter added
V082 | MAJOR | Class public method parameter removed
V083 | MAJOR | Class protected method parameter removed
V084 | PATCH | Class private method parameter removed
V085 | MAJOR | Class public method parameter typing added
V086 | MAJOR | Class protected method parameter typing added
V087 | PATCH | Class private method parameter typing added
V088 | MAJOR | Class public method parameter typing removed
V089 | MAJOR | Class protected method parameter typing removed
V090 | PATCH | Class private method parameter typing removed
V091 | MINOR | Class public method parameter default added
V092 | MINOR | Class protected method parameter default added
V093 | PATCH | Class private method parameter default added
V094 | MAJOR | Class public method parameter default removed
V095 | MAJOR | Class protected method parameter default removed
V096 | PATCH | Class private method parameter default removed
V097 | MAJOR | Class public method parameter default value changed
V098 | MAJOR | Class protected method parameter default value changed
V099 | PATCH | Class private method parameter default value changed
V139 | MAJOR | Class method return type added
V140 | MINOR | Class method return type removed
V141 | MAJOR | Class method return type changed
V148 | MAJOR | Class method visibility narrowed
V149 | MINOR | Class method visibility widened
V150 | PATCH | Class public method name case changed
V156 | PATCH | Class protected method name case changed
V157 | PATCH | Class private method name case changed
V154 | PATCH | Class name case changed
V163 | MAJOR | Class property visibility narrowed
V164 | MINOR | Class property visibility widened
V167 | MAJOR | Class method static modifier added
V168 | MAJOR | Class method static modifier removed
V173 | MAJOR | Class method final modifier added
V174 | MINOR | Class method final modifier removed
V177 | MAJOR | Class method abstract modifier added
V178 | MINOR | Class method abstract modifier removed
V181 | MAJOR | Class property type added
V182 | MINOR | Class property type removed
V183 | MAJOR | Class property type changed
V187 | PATCH | Class property default value changed
V189 | MAJOR | Class property static modifier added
V190 | MAJOR | Class property static modifier removed
V193 | MAJOR | Class property readonly modifier added
V242 | MINOR | Class property readonly modifier removed
V195 | MAJOR | Class final modifier added
V196 | MINOR | Class final modifier removed
V197 | MAJOR | Class abstract modifier added
V198 | MINOR | Class abstract modifier removed
V199 | MAJOR | Class readonly modifier added
V200 | MINOR | Class readonly modifier removed
V201 | MAJOR | Class public constant added
V202 | MAJOR | Class protected constant added
V203 | PATCH | Class private constant added
V204 | MAJOR | Class public constant removed
V205 | MAJOR | Class protected constant removed
V206 | PATCH | Class private constant removed
V207 | MAJOR | Class constant value changed
V208 | MAJOR | Class constant visibility narrowed
V209 | MINOR | Class constant visibility widened
V213 | MAJOR | Class parent changed
V214 | MAJOR | Class interface removed
V215 | MINOR | Class interface added
V118 | MAJOR | Final class public method parameter removed
V119 | PATCH | Final class protected method parameter removed
V120 | PATCH | Final class private method parameter removed
V121 | MAJOR | Final class public method parameter typing added
V122 | PATCH | Final class protected method parameter typing added
V123 | PATCH | Final class private method parameter typing added
V124 | MINOR | Final class public method parameter typing removed
V125 | PATCH | Final class protected method parameter typing removed
V126 | PATCH | Final class private method parameter typing removed
V127 | MINOR | Final class public method parameter default added
V128 | MINOR | Final class protected method parameter default added
V129 | PATCH | Final class private method parameter default added
V130 | MAJOR | Final class public method parameter default removed
V131 | PATCH | Final class protected method parameter default removed
V132 | PATCH | Final class private method parameter default removed
V133 | MINOR | Final class public method parameter default value changed
V134 | PATCH | Final class protected method parameter default value changed
V135 | PATCH | Final class private method parameter default value changed
V220 | MAJOR | Class method parameter by-ref added
V221 | MAJOR | Class method parameter by-ref removed
V228 | MAJOR | Class method parameter variadic added
V229 | MAJOR | Class method parameter variadic removed
V253 | PATCH | Class public method added (exists in supertype)
V254 | PATCH | Class protected method added (exists in supertype)
V255 | PATCH | Class private method added (exists in supertype)
V256 | PATCH | Class public method removed (exists in supertype)
V257 | PATCH | Class protected method removed (exists in supertype)
V258 | PATCH | Class private method removed (exists in supertype)
V267 | PATCH | Class parent changed with all methods preserved

Final class rules follow two principles:

* Public methods are the only externally visible API and the class cannot be extended, so they follow the same semantics as functions (V001-V073): MAJOR when external callers can break (V080, V118, V121, V130), MINOR for backward compatible or internal-only changes (V017, V124, V127, V133).
* Protected and private methods cannot be accessed outside of a final class, so capability additions are MINOR (V021, V081, V128) while changes that can break internal callers are PATCH (V018, V022, V030, V119-V120, V122-V123, V125-V126, V129, V131-V132, V134-V135).

Removing a public or private method of a final class is already covered by V006 (MAJOR) and V029 (PATCH).

For rules where the level does not differ by visibility (for example V139, V167 or V148), a single code is used for the class/trait context instead of one code per visibility.


# Interface

Code | Level | Rule
-----|-------|-------
V032 | MINOR | Interface added
V033 | MAJOR | Interface removed
V034 | MAJOR | Interface method added
V035 | MAJOR | Interface method removed
V036 | MAJOR | Interface method parameter added
V063 | PATCH | Interface method parameter name changed
V074 | MAJOR | Interface method parameter removed
V075 | MAJOR | Interface method parameter typing added
V076 | MAJOR | Interface method parameter typing removed
V077 | MINOR | Interface method parameter default added
V078 | MAJOR | Interface method parameter default removed
V079 | MAJOR | Interface method parameter default value changed
V142 | MAJOR | Interface method return type added
V143 | MINOR | Interface method return type removed
V144 | MAJOR | Interface method return type changed
V151 | PATCH | Interface method name case changed
V153 | PATCH | Interface name case changed
V171 | MAJOR | Interface method static modifier added
V172 | MAJOR | Interface method static modifier removed
V210 | MINOR | Interface constant added
V211 | MAJOR | Interface constant removed
V212 | MAJOR | Interface constant value changed
V216 | MAJOR | Interface parent added
V217 | MINOR | Interface parent removed
V222 | MAJOR | Interface method parameter by-ref added
V223 | MAJOR | Interface method parameter by-ref removed
V230 | MAJOR | Interface method parameter variadic added
V231 | MAJOR | Interface method parameter variadic removed
V259 | PATCH | Interface method added (exists in supertype)
V260 | PATCH | Interface method removed (exists in supertype)


# Trait

Code | Level | Rule
-----|-------|-------
V037 | MAJOR | Trait removed
V038 | MAJOR | Trait public method removed
V039 | MAJOR | Trait protected method removed
V040 | MAJOR | Trait public property removed
V041 | MAJOR | Trait protected property removed
V042 | MAJOR | Trait public method parameter added
V043 | MAJOR | Trait protected method parameter added
V044 | MAJOR | New public constructor (does not match supertype)
V045 | MAJOR | New protected constructor (does not match supertype)
V047 | MAJOR | Trait public method added
V048 | MAJOR | Trait protected method added
V049 | MAJOR | Trait public property added
V050 | MAJOR | Trait protected property added
V055 | MAJOR | Trait private property added
V056 | MAJOR | Trait private property removed
V057 | MAJOR | Trait private method added
V058 | MAJOR | Trait private method removed
V046 | MINOR | Trait added
V051 | ----- | *REMOVED*
V052 | PATCH | Trait public method implementation changed
V053 | PATCH | Trait protected method implementation changed
V054 | PATCH | Trait private method implementation changed
V059 | MAJOR | Trait private method parameter added
V064 | PATCH | Trait public method parameter name changed
V065 | PATCH | Trait protected method parameter name changed
V066 | PATCH | Trait private method parameter name changed
V100 | MAJOR | Trait public method parameter removed
V101 | MAJOR | Trait protected method parameter removed
V102 | MAJOR | Trait private method parameter removed
V103 | MAJOR | Trait public method parameter typing added
V104 | MAJOR | Trait protected method parameter typing added
V105 | MAJOR | Trait private method parameter typing added
V106 | MAJOR | Trait public method parameter typing removed
V107 | MAJOR | Trait protected method parameter typing removed
V108 | MAJOR | Trait private method parameter typing removed
V109 | MINOR | Trait public method parameter default added
V110 | MINOR | Trait protected method parameter default added
V111 | MINOR | Trait private method parameter default added
V112 | MAJOR | Trait public method parameter default removed
V113 | MAJOR | Trait protected method parameter default removed
V114 | MAJOR | Trait private method parameter default removed
V115 | MAJOR | Trait public method parameter default value changed
V116 | MAJOR | Trait protected method parameter default value changed
V117 | MAJOR | Trait private method parameter default value changed
V145 | MAJOR | Trait method return type added
V146 | MINOR | Trait method return type removed
V147 | MAJOR | Trait method return type changed
V152 | PATCH | Trait public method name case changed
V158 | PATCH | Trait protected method name case changed
V159 | PATCH | Trait private method name case changed
V155 | PATCH | Trait name case changed
V161 | MAJOR | Trait method visibility narrowed
V162 | MINOR | Trait method visibility widened
V165 | MAJOR | Trait property visibility narrowed
V166 | MINOR | Trait property visibility widened
V169 | MAJOR | Trait method static modifier added
V170 | MAJOR | Trait method static modifier removed
V175 | MAJOR | Trait method final modifier added
V176 | MINOR | Trait method final modifier removed
V179 | MAJOR | Trait method abstract modifier added
V180 | MINOR | Trait method abstract modifier removed
V184 | MAJOR | Trait property type added
V185 | MINOR | Trait property type removed
V186 | MAJOR | Trait property type changed
V188 | PATCH | Trait property default value changed
V191 | MAJOR | Trait property static modifier added
V192 | MAJOR | Trait property static modifier removed
V194 | MAJOR | Trait property readonly modifier added
V243 | MINOR | Trait property readonly modifier removed
V224 | MAJOR | Trait method parameter by-ref added
V225 | MAJOR | Trait method parameter by-ref removed
V232 | MAJOR | Trait method parameter variadic added
V233 | MAJOR | Trait method parameter variadic removed
V244 | MAJOR | Trait public constant added
V245 | MAJOR | Trait protected constant added
V246 | MAJOR | Trait private constant added
V247 | MAJOR | Trait public constant removed
V248 | MAJOR | Trait protected constant removed
V249 | MAJOR | Trait private constant removed
V250 | MAJOR | Trait constant value changed
V251 | MAJOR | Trait constant visibility narrowed
V252 | MINOR | Trait constant visibility widened
V261 | PATCH | Trait public method added (exists in supertype)
V262 | PATCH | Trait protected method added (exists in supertype)
V263 | PATCH | Trait private method added (exists in supertype)
V264 | PATCH | Trait public method removed (exists in supertype)
V265 | PATCH | Trait protected method removed (exists in supertype)
V266 | PATCH | Trait private method removed (exists in supertype)


# Enum

Code | Level | Rule
-----|-------|-------
V234 | MINOR | Enum added
V235 | MAJOR | Enum removed
V236 | MINOR | Enum case added
V237 | MAJOR | Enum case removed
V238 | MAJOR | Enum case value changed
V239 | MAJOR | Enum backing type changed
V240 | MINOR | Enum interface added
V241 | MAJOR | Enum interface removed

Enum methods use the final class method rules, and enum constants use the class constant rules.
