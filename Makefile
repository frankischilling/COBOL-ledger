.PHONY: build reset clean sample-csv sample-fixed test serve

build:
	./scripts/build.sh

reset:
	./scripts/reset-runtime.sh

clean:
	./scripts/clean.sh

sample-csv: build
	./scripts/reset-runtime.sh
	./scripts/run-sample.sh csv

sample-fixed: build
	./scripts/reset-runtime.sh
	./scripts/run-sample.sh fixed

test:
	./scripts/test.sh

serve:
	php -S 127.0.0.1:8000 -t public
