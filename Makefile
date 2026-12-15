.PHONY: start dev setup

start:
	@if ! docker info > /dev/null 2>&1; then \
		echo "Starting OrbStack..."; \
		orb start; \
		until docker info > /dev/null 2>&1; do sleep 1; done; \
		echo "OrbStack ready."; \
	fi
	ddev start
	ddev launch

dev:
	ddev exec npm run dev

setup:
	ddev composer setup
