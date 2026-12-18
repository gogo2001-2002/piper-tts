FROM artibex/piper-http:latest

RUN pip install --no-cache-dir waitress==3.0.2
COPY server.py /app/multivoice.py
ENV PIPER_MODELS_DIR=/app/models
EXPOSE 5000
CMD ["python", "-u", "/app/multivoice.py"]
