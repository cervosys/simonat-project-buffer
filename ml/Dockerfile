FROM python:3.11-slim

WORKDIR /app/ml

COPY ml/requirements.txt ./requirements.txt
RUN pip install --no-cache-dir -r requirements.txt

COPY ml/ .

CMD ["python", "--version"]
