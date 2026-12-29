# Changelog

## [1.4.0](https://github.com/jbats3108/ovrload/compare/v1.3.0...v1.4.0) (2026-12-29)


### Features

* **exercises:** add per-user exercise aliases for shared progress ([bb1fca3](https://github.com/jbats3108/ovrload/commit/bb1fca349b35656fff54d93cb5b6bdbf011e3d04))
* **exercises:** look up an exercise's last achieved set across routines ([45397c8](https://github.com/jbats3108/ovrload/commit/45397c8fcffd5ce2ad3b755a77840155a07fc671))
* **progress:** shared exercise progress ([ecafb73](https://github.com/jbats3108/ovrload/commit/ecafb73a23b7d211424b2682a9f219dde0988460))
* **routines:** hint an exercise's last achieved set in the picker ([b501483](https://github.com/jbats3108/ovrload/commit/b5014839837ebb898261ba709b3dfa6c3a4a8197))
* **settings:** add exercise-link CRUD on the Training page ([9dc9823](https://github.com/jbats3108/ovrload/commit/9dc9823cda79ded42df55db805692c62c81b8893))
* **settings:** add jump links to the Training preferences page ([0bd4715](https://github.com/jbats3108/ovrload/commit/0bd47156e6095d58fdd950b5e3af08b3b4910ae1))
* **settings:** manage exercise links on the Training page ([7f0cf71](https://github.com/jbats3108/ovrload/commit/7f0cf71fc1c71d02d65796f35a0beae21d618de8))


### Bug Fixes

* **deps:** patch four PHP packages flagged by composer audit ([22b6e24](https://github.com/jbats3108/ovrload/commit/22b6e2455dd46dab99d6702ef415ae02bbdcaa23))
* **deps:** patch four PHP packages flagged by composer audit ([20a3feb](https://github.com/jbats3108/ovrload/commit/20a3feb9a2dd13c9b627bfea52aeadbdd464e1f9))
* **settings:** load the exercise catalog into the links picker ([785db52](https://github.com/jbats3108/ovrload/commit/785db52e18a6e81eb2b4b929cb7f302eedf82258))

## [1.3.0](https://github.com/jbats3108/ovrload/compare/v1.2.2...v1.3.0) (2026-12-24)


### Features

* **routines:** fill run-the-rack from the saved dumbbell rack ([046c0d9](https://github.com/jbats3108/ovrload/commit/046c0d981862962bd4d45b7fb453717aeadca4cc))
* **routines:** warn when a dumbbell weight is off the rack ([978dfdb](https://github.com/jbats3108/ovrload/commit/978dfdb17af21999b814fd36974c66cd24389738))
* **settings:** add a gym dumbbell rack ([88a4804](https://github.com/jbats3108/ovrload/commit/88a48046671753a7e64f5c478a93f99cc43a3a2a))
* **settings:** add a per-user gym dumbbell rack ([ac45d6b](https://github.com/jbats3108/ovrload/commit/ac45d6b59526ea07b6fac162c1ac401896a4c22d))
* **settings:** build the dumbbell rack from ranges ([116d626](https://github.com/jbats3108/ovrload/commit/116d62655a69a6ff00c61264be26876cf0b63601))
* **settings:** confirm the dumbbell rack save where you are ([33aeea4](https://github.com/jbats3108/ovrload/commit/33aeea49c5d5e7b2ef4a8db791dd339ceb57b6f2))
* **workouts:** show the dumbbell rack guide in Play ([3f16082](https://github.com/jbats3108/ovrload/commit/3f16082a7df8a215af0b88182fa044741810ef27))

## [1.2.2](https://github.com/jbats3108/ovrload/compare/v1.2.1...v1.2.2) (2026-12-22)


### Bug Fixes

* **ci:** upgrade league/commonmark ([b473dcc](https://github.com/jbats3108/ovrload/commit/b473dcc24e9b9a2d3571983188a94ec535fa810d))

## [1.2.1](https://github.com/jbats3108/ovrload/compare/v1.2.0...v1.2.1) (2026-12-17)


### Bug Fixes

* **deps:** bump guzzlehttp/guzzle to 8.8.1 for the proxy header advisory ([f3b7237](https://github.com/jbats3108/ovrload/commit/f3b723776f74f94f88929c570876d9147b2a1dd1))
* **deps:** bump guzzlehttp/guzzle to 8.8.1 for the proxy header advisory ([cbb78b6](https://github.com/jbats3108/ovrload/commit/cbb78b6409fd9b4a871d904e49286f2dc83199d8))

## [1.2.0](https://github.com/jbats3108/ovrload/compare/v1.1.0...v1.2.0) (2026-12-16)


### Features

* **history:** export a workout as .fit and copy its summary ([43cc4de](https://github.com/jbats3108/ovrload/commit/43cc4de01f295f8838b4818aa2b1fc59e9f7e2cc))
* **seeders:** seed finished demo workouts with backdated windows ([d94d167](https://github.com/jbats3108/ovrload/commit/d94d1674062ae1e6864fb92948e1d1b2380f6e77))
* **workouts:** add FIT category, timeline and summary helpers ([f1d3f45](https://github.com/jbats3108/ovrload/commit/f1d3f45d058ca5022a558c16ef7451fe74a20c67))
* **workouts:** encode finished workouts as a FIT activity ([95bcbab](https://github.com/jbats3108/ovrload/commit/95bcbab9e5552814bf08243db7be5399ba0a5974))
* **workouts:** export finished workouts as .fit for Garmin and Strava ([f37d423](https://github.com/jbats3108/ovrload/commit/f37d42308511fed8760d8c589d4e42e5622109d5))
* **workouts:** expose FIT export metadata on the player payload ([c6de240](https://github.com/jbats3108/ovrload/commit/c6de24026f80c75e0df4bbb215d43972f7c70603))


### Bug Fixes

* block muscle-group delete when exercises still reference it ([ffd198d](https://github.com/jbats3108/ovrload/commit/ffd198da8bce066df42227a91d448b5ae3a69d6d))
* **deps:** bump framework and json5 past security advisories ([1785168](https://github.com/jbats3108/ovrload/commit/178516824f64dc9545dd1df74d4f8c455712815d))
* **deps:** bump framework and json5 past security advisories ([1fa23bb](https://github.com/jbats3108/ovrload/commit/1fa23bbe12e413f55060d5c90ebcbdeb94c92e67))
* **deps:** patch symfony components for the 2026-12-16 security release ([b28f6e4](https://github.com/jbats3108/ovrload/commit/b28f6e4781ee669725981e2cbc15d7ba8cf93446))
* **deps:** patch symfony components for the 2026-12-16 security release ([b852a1a](https://github.com/jbats3108/ovrload/commit/b852a1ae4951f9474fceb6ff803939bf0075b0ef))
* enforce shared exercise slug uniqueness and shared-only deletes ([625782b](https://github.com/jbats3108/ovrload/commit/625782bc7c49d5930f80517a1c1358ed43809519))
* guard shell mutations and align admin catalog filter fields ([d14a926](https://github.com/jbats3108/ovrload/commit/d14a9267717ed7338aeebbc034728009db8cad40))
* remove obsolete muscle group mutation state ([f99ffef](https://github.com/jbats3108/ovrload/commit/f99ffef8efe49921dfaca34460f9150d06b69f2a))
* restore skip-rest confirmation in RestStage ([#19](https://github.com/jbats3108/ovrload/issues/19)) ([3ea3c09](https://github.com/jbats3108/ovrload/commit/3ea3c0968d8fd41bcbf7d46bb459651b2dd5538b))
* Shared + FE shell code review (slice 5) ([bf57300](https://github.com/jbats3108/ovrload/commit/bf573001fe0eadddfbc1b9d4d6bc5ee3cdac2b2b))
* **workouts:** write the FIT activity summary and timer framing ([c0a8ed1](https://github.com/jbats3108/ovrload/commit/c0a8ed12982d753c7acc067ea2d46c9d03b9b76c))

## [1.1.0](https://github.com/jbats3108/ovrload/compare/v1.0.1...v1.1.0) (2026-12-16)


### Features

* **history:** export a workout as .fit and copy its summary ([43cc4de](https://github.com/jbats3108/ovrload/commit/43cc4de01f295f8838b4818aa2b1fc59e9f7e2cc))
* **seeders:** seed finished demo workouts with backdated windows ([d94d167](https://github.com/jbats3108/ovrload/commit/d94d1674062ae1e6864fb92948e1d1b2380f6e77))
* **workouts:** add FIT category, timeline and summary helpers ([f1d3f45](https://github.com/jbats3108/ovrload/commit/f1d3f45d058ca5022a558c16ef7451fe74a20c67))
* **workouts:** encode finished workouts as a FIT activity ([95bcbab](https://github.com/jbats3108/ovrload/commit/95bcbab9e5552814bf08243db7be5399ba0a5974))
* **workouts:** export finished workouts as .fit for Garmin and Strava ([f37d423](https://github.com/jbats3108/ovrload/commit/f37d42308511fed8760d8c589d4e42e5622109d5))
* **workouts:** expose FIT export metadata on the player payload ([c6de240](https://github.com/jbats3108/ovrload/commit/c6de24026f80c75e0df4bbb215d43972f7c70603))


### Bug Fixes

* **deps:** patch symfony components for the 2026-12-16 security release ([b28f6e4](https://github.com/jbats3108/ovrload/commit/b28f6e4781ee669725981e2cbc15d7ba8cf93446))
* **deps:** patch symfony components for the 2026-12-16 security release ([b852a1a](https://github.com/jbats3108/ovrload/commit/b852a1ae4951f9474fceb6ff803939bf0075b0ef))
* **workouts:** write the FIT activity summary and timer framing ([c0a8ed1](https://github.com/jbats3108/ovrload/commit/c0a8ed12982d753c7acc067ea2d46c9d03b9b76c))

## [1.0.2](https://github.com/jbats3108/ovrload/compare/v1.0.1...v1.0.2) (2026-12-16)


### Bug Fixes

* **deps:** patch symfony components for the 2026-12-16 security release ([b28f6e4](https://github.com/jbats3108/ovrload/commit/b28f6e4781ee669725981e2cbc15d7ba8cf93446))
* **deps:** patch symfony components for the 2026-12-16 security release ([b852a1a](https://github.com/jbats3108/ovrload/commit/b852a1ae4951f9474fceb6ff803939bf0075b0ef))

## [1.0.1](https://github.com/jbats3108/ovrload/compare/v1.0.0...v1.0.1) (2026-12-16)


### Bug Fixes

* **deps:** bump framework and json5 past security advisories ([1785168](https://github.com/jbats3108/ovrload/commit/178516824f64dc9545dd1df74d4f8c455712815d))
* **deps:** bump framework and json5 past security advisories ([1fa23bb](https://github.com/jbats3108/ovrload/commit/1fa23bbe12e413f55060d5c90ebcbdeb94c92e67))
