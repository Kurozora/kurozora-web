#!/usr/bin/env bash
#
# Push the backend Docker image to ECR and keep the image it replaces as `previous` for rollbacks.

set -euo pipefail

ENV_FILE=.env.docker

[[ -f "$ENV_FILE" ]] || { echo "$ENV_FILE not found" >&2; exit 1; }

set -a
# shellcheck disable=SC1090
source "$ENV_FILE"
set +a

# Use your own AWS login, not the app's runtime keys.
unset AWS_ACCESS_KEY_ID AWS_SECRET_ACCESS_KEY AWS_SESSION_TOKEN

: "${AWS_REGION:?missing in $ENV_FILE}"
: "${ECR_REPOSITORY:?missing in $ENV_FILE}"

ACCOUNT_ID=$(aws sts get-caller-identity --query Account --output text)
REGISTRY="${ACCOUNT_ID}.dkr.ecr.${AWS_REGION}.amazonaws.com"
ECR_TAG="${REGISTRY}/${ECR_REPOSITORY}:latest"

ecr_image() {
    aws ecr batch-get-image \
        --region "$AWS_REGION" \
        --repository-name "$ECR_REPOSITORY" \
        --image-ids "imageTag=$1" \
        --query "images[0].$2" \
        --output text
}

LATEST_DIGEST=$(ecr_image latest imageId.imageDigest)
PREVIOUS_DIGEST=$(ecr_image previous imageId.imageDigest)

if [[ "$LATEST_DIGEST" == "None" ]]; then
    echo ">>> No latest image in ECR yet, nothing to keep"
elif [[ "$LATEST_DIGEST" == "$PREVIOUS_DIGEST" ]]; then
    echo ">>> previous already points to $LATEST_DIGEST"
else
    aws ecr put-image \
        --region "$AWS_REGION" \
        --repository-name "$ECR_REPOSITORY" \
        --image-tag previous \
        --image-manifest "$(ecr_image latest imageManifest)" \
        --image-manifest-media-type "$(ecr_image latest imageManifestMediaType)" \
        > /dev/null
    echo ">>> Tagged $LATEST_DIGEST as previous"
fi

docker push "$ECR_TAG"

echo ""
echo ">>> Pushed: $ECR_TAG"
