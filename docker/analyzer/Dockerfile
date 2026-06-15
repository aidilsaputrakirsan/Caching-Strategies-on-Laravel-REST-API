# Python 3.11 analysis container — deterministic, reproducible stats + plots.
FROM python:3.11-slim

RUN pip install --no-cache-dir \
        pandas==2.2.2 \
        numpy==1.26.4 \
        scipy==1.13.1 \
        statsmodels==0.14.2 \
        scikit-posthocs==0.9.0 \
        seaborn==0.13.2 \
        matplotlib==3.9.0

WORKDIR /work
CMD ["python", "--version"]
