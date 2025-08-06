FROM php:8.4-cli-alpine
WORKDIR /app
COPY src ./src
COPY bin ./bin
COPY examples ./examples
COPY composer.json ./
RUN chmod +x /app/bin/contract-sniffer
ENTRYPOINT ["php", "/app/bin/contract-sniffer"]
